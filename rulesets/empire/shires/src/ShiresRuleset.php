<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Shires;

use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;

/**
 * Shires of Arcady: the config ruleset plus the shire's own rules, each read from its own config section.
 *
 * - `workdays`: fields yield grain only on a day spent harvesting, mines silver only on a day spent digging.
 * - `income`: the income per head moves a share of the way each day toward a ceiling set by markets per person (and
 *   trade learning); taxes are people x income per head x the tax rate.
 * - `people`: growth slows as the tax rises above `tax_par`, and quickens below it.
 * - `morale`: a percentage that comes back each day, faster on a rally day, and multiplies attack and defence.
 * - `research`: a day of study adds a point to one of five kinds of learning, each point worth `per_point` up to `max`.
 * - `forts`: keeps raise defence, but only against the attack types in `against`.
 * - `damage`: the special attacks wreck a share of some buildings; an assault wrecks that share of every building on the
 *   land it takes.
 * - Buildings stand on acres: a building needs a free acre.
 * - `idle`: what a day left unplayed does.
 *
 * Morale, the income per head and learning are kept in the empire's `extra` (ruleset-only state), so they can't be
 * traded or stolen like resources.
 */
class ShiresRuleset extends ConfigRuleset
{
    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = $this->problems($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    public function newEmpire(array $choices): EmpireState
    {
        $s = parent::newEmpire($choices);
        $learning = array_fill_keys(array_values($this->config['research']['actions']), 0);
        return $s->with(['extra' => [
            'morale' => (int)$this->config['morale']['start'],
            'income' => (float)$this->config['income']['start'],
            'learning' => $learning,
        ] + $s->extra]);
    }

    // ---------------------------------------------------------------- the shire's figures

    /** Morale, 0 to 100. */
    public function morale(EmpireState $s): int
    {
        return (int)($s->extra['morale'] ?? $this->config['morale']['start']);
    }

    /** Silver a person earns in a day, before tax. */
    public function incomePerHead(EmpireState $s): float
    {
        return (float)($s->extra['income'] ?? $this->config['income']['start']);
    }

    /** The bonus one kind of learning gives, as a share (0.05 = 5%). */
    public function learning(EmpireState $s, string $area): float
    {
        $r = $this->config['research'];
        return min((float)$r['max'], ($s->extra['learning'][$area] ?? 0) * (float)$r['per_point']);
    }

    /** Where the income per head is heading: base plus per_market for each market per person, raised by trade learning. */
    public function incomeCeiling(EmpireState $s): float
    {
        $i = $this->config['income'];
        $markets = $s->buildings[$i['market']] ?? 0;
        return ($i['base'] + $i['per_market'] * $markets / max(1, $s->population)) * (1 + $this->learning($s, 'trade'));
    }

    /** Acres with no building on them. */
    public function freeAcres(EmpireState $s): int
    {
        return max(0, $s->totalLand() - array_sum($s->buildings));
    }

    /** The keeps' lift on defence, as a factor. */
    public function fortFactor(EmpireState $s): float
    {
        $f = $this->config['forts'];
        $acres = $s->totalLand();
        $share = $acres > 0 ? ($s->buildings[$f['building']] ?? 0) / $acres : 0.0;
        return 1 + min((float)$f['max'], $share * (float)$f['per_share']);
    }

    public function modifier(EmpireState $state, string $name, ?string $action = null): float
    {
        $m = parent::modifier($state, $name, $action);
        $workday = $this->config['workdays'][$name] ?? null;
        if ($workday !== null && $action !== $workday) {
            return 0.0;
        }
        foreach ($this->ruleFactors($state, $name) as $factor) {
            $m *= $factor;
        }
        return $m;
    }

    /**
     * The engine's sources (race, buildings, settings) and the shire's own standing rules: learning, the tax's drag on
     * growth, morale and the keeps. Workdays are left out, and so is learning on the produce of a workday (grain,
     * silver): outside a harvest or dig day those modifiers are 0, so they aren't standing bonuses.
     */
    public function modifierSources(EmpireState $state): array
    {
        $out = parent::modifierSources($state);
        $rules = [];
        foreach (['housing', 'unit_cost', 'growth', 'attack', 'defence'] as $name) {
            foreach ($this->ruleFactors($state, $name) as $rule => $factor) {
                if (abs($factor - 1.0) > 1e-9) {
                    $rules[$rule][$name] = $factor;
                }
            }
        }
        foreach ($rules as $rule => $mods) {
            $out[] = ['kind' => 'rule', 'key' => (string)$rule, 'count' => 1, 'modifiers' => $mods];
        }
        return $out;
    }

    /**
     * What each of the shire's own rules multiplies a modifier by now, keyed by rule (learning:<area>, tax, morale,
     * forts). modifier() applies all of them; modifierSources() lists the standing ones.
     * @return array<string,float>
     */
    private function ruleFactors(EmpireState $state, string $name): array
    {
        $learning = ['production.grain' => 'fields', 'production.silver' => 'mines', 'housing' => 'housing',
            'unit_cost' => 'arms'];
        $out = [];
        if (isset($learning[$name])) {
            $area = $learning[$name];
            $out["learning:$area"] = $name === 'unit_cost' ? 1 - $this->learning($state, $area)
                : 1 + $this->learning($state, $area);
        }
        if ($name === 'growth') {
            $out['tax'] = max(0.0, 1 + ($this->config['people']['tax_par'] - $state->taxRate)
                * $this->config['people']['tax_drag']);
        }
        if ($name === 'attack' || $name === 'defence') {
            $out['morale'] = $this->morale($state) / 100;
        }
        if ($name === 'defence') {
            $out['forts'] = $this->fortFactor($state);
        }
        return $out;
    }

    /** A building needs an acre with nothing on it. */
    public function cannotBuild(EmpireState $state, string $building): ?string
    {
        return parent::cannotBuild($state, $building) ?? ($this->freeAcres($state) < 1 ? 'room' : null);
    }

    /** Keeps hold only against the attacks in forts.against: against the rest, the attack is lifted to cancel them. */
    public function attackPower(string $type, float $power, EmpireState $attacker, EmpireState $defender): float
    {
        return in_array($type, $this->config['forts']['against'], true) ? $power : $power * $this->fortFactor($defender);
    }

    /**
     * A won special attack wrecks its share of the buildings in `damage`; a won assault takes its share of the land and
     * wrecks that share of every building, which stood on it. Captured acres arrive empty.
     */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        if (!$battle['won']) {
            return parent::battleOutcome($type, $battle, $share, $attacker, $defender);
        }
        $damage = $this->config['damage'][$type] ?? null;
        $out = $damage === null
            ? parent::battleOutcome($type, $battle, $share, $attacker, $defender)
            : ['attacker' => $attacker, 'defender' => $defender, 'gains' => [], 'destroyed' => [], 'effects' => []];
        $buildings = $out['defender']->buildings;
        foreach ($damage ?? array_keys($buildings) as $b) {
            $n = (int)floor(($buildings[$b] ?? 0) * $share);
            if ($n > 0) {
                $buildings[$b] -= $n;
                $out['destroyed'][$b] = $n;
            }
        }
        $out['defender'] = $out['defender']->with(['buildings' => array_filter($buildings)]);
        return $out;
    }

    /** A day left unplayed harvests when the grain won't last `idle.days` days, and does `idle.otherwise` if not. */
    public function autoAction(EmpireState $state): ?string
    {
        $idle = $this->config['idle'];
        $need = $state->population * $this->config['population']['food_per_person'] * $idle['days'];
        return $state->resource('grain') < $need ? $idle['harvest'] : $idle['otherwise'];
    }

    // ---------------------------------------------------------------- the day

    /** The income per head moves toward its ceiling, then the shire's taxes come in. */
    protected function collectTax(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $pull = (float)$this->config['income']['pull'] * $c->scale;
        $income = round($this->incomePerHead($s) + $pull * ($this->incomeCeiling($s) - $this->incomePerHead($s)), 4);
        $s = $s->with(['extra' => ['income' => $income] + $s->extra]);
        $tax = (int)round($s->population * $income * $s->taxRate / 100 * $c->scale * $this->modifier($s, 'income', $c->action));
        if ($tax <= 0) {
            return $s;
        }
        $money = (string)$this->resourceWithRole('money');
        $r->add('taxes', ['amount' => $tax, 'resource' => $money]);
        return $s->with(['resources' => [$money => $s->resource($money) + $tax] + $s->resources]);
    }

    /** After the hunger check: morale comes back, more on a rally day, and a day of study adds a point of learning. */
    protected function unrest(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $s = parent::unrest($s, $c, $r, $flags);
        $m = $this->config['morale'];
        $extra = $s->extra;
        $gain = (int)round($m['daily'] * $c->scale) + ($c->action === $m['action'] ? (int)$m['rally'] : 0);
        $morale = min((int)$m['max'], $this->morale($s) + $gain);
        if ($c->action === $m['action']) {
            $r->add('rallied', ['morale' => $morale]);
        }
        $extra['morale'] = $morale;
        $area = $this->config['research']['actions'][$c->action ?? ''] ?? null;
        if ($area !== null) {
            $extra['learning'][$area] = ($extra['learning'][$area] ?? 0) + 1;
            $r->add('studied', ['area' => $area, 'percent' => round($this->learning($s->with(['extra' => $extra]), $area) * 100, 1)]);
        }
        return $s->with(['extra' => $extra]);
    }

    // ---------------------------------------------------------------- checks

    /** @return list<string> problems with the shire's own config sections */
    private function problems(array $c): array
    {
        $out = [];
        foreach (['workdays', 'income', 'people', 'morale', 'research', 'forts', 'damage', 'idle'] as $section) {
            if (!is_array($c[$section] ?? null)) {
                $out[] = "$section: is missing";
            }
        }
        if ($out !== []) {
            return $out;
        }
        $actions = array_keys($c['actions'] ?? []);
        $buildings = array_keys($c['buildings'] ?? []);
        $named = array_merge(array_values($c['workdays']), [$c['morale']['action'], $c['idle']['harvest'],
            $c['idle']['otherwise']], array_keys($c['research']['actions']));
        foreach ($named as $action) {
            if (!in_array($action, $actions, true)) {
                $out[] = "the action '$action' is not in actions";
            }
        }
        $wrecked = array_merge([$c['income']['market'], $c['forts']['building']], ...array_values($c['damage']));
        foreach ($wrecked as $b) {
            if (!in_array($b, $buildings, true)) {
                $out[] = "the building '$b' is not in buildings";
            }
        }
        // a round without attacks (the engine's `peaceful` round modifier) has no attack types to name
        foreach (empty($c['attack_types']) ? [] : array_merge(array_keys($c['damage']), $c['forts']['against']) as $type) {
            if (!isset($c['attack_types'][$type])) {
                $out[] = "the attack type '$type' is not in attack_types";
            }
        }
        return $out;
    }
}
