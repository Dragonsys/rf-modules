<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Shires;

use RealmForge\Core\GameError;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\ActionResult;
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
 *   learning in commerce); taxes are people x income per head x the tax rate.
 * - `people`: growth slows as the tax rises above `tax_par`, and quickens below it.
 * - `morale`: the meter that multiplies attack and defence.
 * - `research`: each point of learning, a store of its own, is worth `per_point` up to `max`; a day of study is a ruleset
 *   action of the config, which this class refuses once its kind of learning is full.
 * - `forts`: keeps raise defence, but only against the attack types in `against`, and bowmen and trebuchets gain more.
 * - `missions`: a won mission lands as many times over as the caster's informers per acre outnumber the target's.
 * - `fair_day`: the fair-day pact is worth more with a bigger partner.
 * - `damage`: the special attacks wreck a share of some buildings; an assault wrecks that share of every building on the
 *   land it takes.
 * - Buildings stand on acres: a building needs a free acre. Tearing one down is the engine's own action.
 * - `idle`: what a day left unplayed does.
 *
 * Morale and the income per head are meters, and the five kinds of learning are stores (resources), so they sit on the
 * status page with the rest of the shire's figures; the stores are kept off the markets.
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

    // ---------------------------------------------------------------- the shire's figures

    /** Morale, 0 to 100. */
    public function morale(EmpireState $s): int
    {
        $key = (string)$this->config['morale']['meter'];
        return (int)round($s->meters[$key] ?? $this->meters()[$key]['start']);
    }

    /** Silver a person earns in a day, before tax. */
    public function incomePerHead(EmpireState $s): float
    {
        $key = (string)$this->config['income']['meter'];
        return (float)($s->meters[$key] ?? $this->meters()[$key]['start']);
    }

    /** The bonus one kind of learning gives, as a share (0.05 = 5%): its points times `per_point`, up to `max`. */
    public function learning(EmpireState $s, string $area): float
    {
        $r = $this->config['research'];
        return min((float)$r['max'], $s->resource($area) * (float)$r['per_point']);
    }

    /** True when a kind of learning has reached its top, so a day spent on it would teach nothing. */
    public function learningFull(EmpireState $s, string $area): bool
    {
        return $this->learning($s, $area) >= (float)$this->config['research']['max'] - 1e-9;
    }

    /** Where the income per head is heading: base plus per_market for each market per person, raised by commerce. */
    public function incomeCeiling(EmpireState $s): float
    {
        $i = $this->config['income'];
        $markets = $s->buildings[$i['market']] ?? 0;
        return ($i['base'] + $i['per_market'] * $markets / max(1, $s->population)) * (1 + $this->learning($s, 'commerce'));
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

    /**
     * What the keeps add for the units named in `forts.most`, as a factor on top of fortFactor(): their lift is `times` the
     * ordinary one, so with a lift of 0.5 and times 1.5 they stand at 1.75 where the rest stand at 1.5.
     */
    public function fortExtra(EmpireState $s): float
    {
        $lift = $this->fortFactor($s) - 1;
        return (1 + $lift * (float)$this->config['forts']['most']['times']) / (1 + $lift);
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
        $names = ['housing', 'unit_cost', 'growth', 'attack', 'defence'];
        foreach ($this->config['forts']['most']['units'] as $unit) {
            $names[] = "defence.$unit";
        }
        foreach ($names as $name) {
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
        $learning = ['production.grain' => 'husbandry', 'production.silver' => 'mining', 'housing' => 'building',
            'unit_cost' => 'armoury'];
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
        if (str_starts_with($name, 'defence.') && in_array(substr($name, 8), $this->config['forts']['most']['units'], true)) {
            $out['forts'] = $this->fortExtra($state);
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
     * The same for what the keeps add to bowmen and trebuchets: against an attack the keeps do not hold, their extra is taken
     * back out of the defence in proportion to how much of it those units make up (their defence over all the defenders').
     */
    public function defencePower(string $type, float $power, EmpireState $attacker, EmpireState $defender, array $units): float
    {
        if (in_array($type, $this->config['forts']['against'], true)) {
            return $power;
        }
        $defs = $this->units();
        $most = $total = 0.0;
        foreach ($units['defenders'] as $unit => $count) {
            $strength = $count * (float)$defs[$unit]['defence'];
            $total += $strength;
            if (in_array($unit, $this->config['forts']['most']['units'], true)) {
                $most += $strength;
            }
        }
        return $total > 0 ? $power / (1 + $most / $total * ($this->fortExtra($defender) - 1)) : $power;
    }

    /**
     * A won mission in `missions.ops` lands as many times over as the caster's informers per acre outnumber the target's
     * (the ratio the engine gives), from once up to `cap`. The engine applies it once; this applies the rest: a mission that
     * destroys takes a further share that makes the whole (1 - share) ** times of what was there, and one that sets a
     * modifier sets the same value to the power of the extra times, so that the two multiply to value ** times.
     */
    public function opOutcome(string $op, bool $success, float $ratio, EmpireState $caster, EmpireState $target): array
    {
        $out = parent::opOutcome($op, $success, $ratio, $caster, $target);
        $m = $this->config['missions'];
        $times = min((float)$m['cap'], $ratio);
        if (!$success || $times <= 1.0 || !in_array($op, $m['ops'], true)) {
            return $out;
        }
        $def = $this->ops()[$op];
        $more = $times - 1.0;
        if ($def['effect'] === 'destroy') {
            $share = 1 - (1 - (float)$def['share']) ** $more;
            if ($def['destroys'] === 'population') {
                $target = $target->with(['population' => $target->population - (int)floor($target->population * $share)]);
            } else {
                $field = (string)$def['destroys'];
                $items = $target->{$field};
                foreach ($def['keys'] ?? array_keys($items) as $key) {
                    $items[$key] = ($items[$key] ?? 0) - (int)floor(($items[$key] ?? 0) * $share);
                }
                $target = $target->with([$field => $items]);
            }
            $out['target'] = $target;
        } elseif ($def['effect'] === 'modifier') {
            foreach ($def['modifiers'] as $name => $value) {
                $out['effects'][] = ['side' => 'target', 'modifier' => (string)$name, 'value' => (float)$value ** $more,
                    'minutes' => (int)$def['minutes']];
            }
        }
        $out['notices'][] = ['side' => 'caster', 'event' => 'mission_weight', 'params' => ['op' => $op, 'times' => round($times, 2)]];
        return $out;
    }

    /**
     * The fair-day pact is worth more with a bigger partner: its modifier rises by `per_size` for each whole measure of the
     * caster's land that the partner has beyond it, up to `max`, as a factor on top of the pact's own.
     */
    public function treatyModifiers(string $type, string $role, array $me, array $partner, int $hoursHeld): array
    {
        $f = $this->config['fair_day'];
        if ($type !== $f['treaty'] || $me['land'] < 1 || $partner['land'] <= $me['land']) {
            return [];
        }
        $more = min((float)$f['max'], (float)$f['per_size'] * ($partner['land'] / $me['land'] - 1));
        return [(string)$f['modifier'] => 1 + $more];
    }

    /** A day of study toward a kind of learning that is full teaches nothing, so it is refused before it costs a day. */
    public function perform(string $key, EmpireState $self, ?EmpireState $target, array $params, ActionContext $context): ActionResult
    {
        $area = $this->config['research']['actions'][$key] ?? null;
        if ($area !== null && $this->learningFull($self, $area)) {
            throw new GameError('learning_full', ['area' => $area]);
        }
        return parent::perform($key, $self, $target, $params, $context);
    }

    /** The rankings' own column beside the land and the score (the worth): worth for each acre, to one decimal. */
    public function rankingColumns(EmpireState $state): array
    {
        return parent::rankingColumns($state) + ['worth_per_acre' => round($this->score($state) / max(1, $state->totalLand()), 1)];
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
        $s = $s->with(['meters' => [(string)$this->config['income']['meter'] => $income] + $s->meters]);
        $tax = (int)round($s->population * $income * $s->taxRate / 100 * $c->scale * $this->modifier($s, 'income', $c->action));
        if ($tax <= 0) {
            return $s;
        }
        $money = (string)$this->resourceWithRole('money');
        $r->add('taxes', ['amount' => $tax, 'resource' => $money]);
        return $s->with(['resources' => [$money => $s->resource($money) + $tax] + $s->resources]);
    }

    // ---------------------------------------------------------------- checks

    /** @return list<string> problems with the shire's own config sections */
    private function problems(array $c): array
    {
        $out = [];
        foreach (['workdays', 'income', 'people', 'morale', 'research', 'forts', 'missions', 'fair_day', 'damage', 'idle'] as $section) {
            if (!is_array($c[$section] ?? null)) {
                $out[] = "$section: is missing";
            }
        }
        if ($out !== []) {
            return $out;
        }
        $actions = array_keys($c['actions'] ?? []);
        $own = array_keys($c['ruleset_actions'] ?? []);
        $buildings = array_keys($c['buildings'] ?? []);
        $named = array_merge(array_values($c['workdays']), [$c['idle']['harvest'], $c['idle']['otherwise']]);
        foreach ($named as $action) {
            if (!in_array($action, $actions, true)) {
                $out[] = "the action '$action' is not in actions";
            }
        }
        foreach ($c['research']['actions'] as $action => $store) {
            if (!in_array($action, $own, true)) {
                $out[] = "the study '$action' is not in ruleset_actions";
            }
            if (!isset($c['resources'][$store])) {
                $out[] = "the learning '$store' is not in resources";
            }
        }
        foreach ([$c['morale']['meter'], $c['income']['meter']] as $meter) {
            if (!isset($c['meters'][$meter])) {
                $out[] = "the meter '$meter' is not in meters";
            }
        }
        $wrecked = array_merge([$c['income']['market'], $c['forts']['building']], ...array_values($c['damage']));
        foreach ($wrecked as $b) {
            if (!in_array($b, $buildings, true)) {
                $out[] = "the building '$b' is not in buildings";
            }
        }
        foreach ($c['forts']['most']['units'] ?? [] as $unit) {
            if (!isset($c['units'][$unit])) {
                $out[] = "the unit '$unit' is not in units";
            }
        }
        foreach ($c['missions']['ops'] as $op) {
            if (!isset($c['ops'][$op])) {
                $out[] = "the op '$op' is not in ops";
            }
        }
        if (!isset($c['treaties'][$c['fair_day']['treaty']])) {
            $out[] = "the treaty '{$c['fair_day']['treaty']}' is not in treaties";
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
