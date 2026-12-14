<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Glassfalcon;

use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;

/**
 * The Glass Falcon: the config ruleset plus the county's own rules, each set in its own config section.
 *
 * - `labour`: every person works in one of the trades. The split (`extra.mix`) starts at `labour.mix`; a hiring
 *   action moves `hire_share` of the people into one trade, and they bring the trade's skill down toward
 *   `hire_skill`. Skill (`extra.skill`, per trade) rises `skill_per_month` up to `max_skill`. A trade makes
 *     workers x its job output x skill / 10 x the people's trade factor x improvement bonuses x production modifier
 *   and each worker costs `wage` silver a month (times the people's wage).
 * - `peoples`: each people's trade factors and wage, plus what the engine can't apply yet (attacks, spells, books,
 *   turns: docs/ENGINE_CHANGES.md items 16 and 22). Dwarves build for nothing; wolfkin build nothing; the fey start
 *   with their glade and wellspring.
 * - `approval` (`extra.approval`, 0-100): drifts toward `drift_to` plus lasting bonuses, gains monthly bonuses,
 *   loses points for hunger and unpaid upkeep (`softens` halves the losses), sets the step on the unrest ladder and
 *   scales the room people have: room x (0.5 + approval / 100).
 * - `research`: each point of lore per acre cuts every upkeep by `per_point`, up to `max_cut`.
 * - `storage`, `training`, `bank`, `mine`, `walls`, `skyhold`: improvements that stop decay, train troops a month,
 *   pay interest, find silver, shield goods from capture, and hide people from capture.
 */
class FalconRuleset extends ConfigRuleset
{
    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = $this->checkOwn($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    // ---------------------------------------------------------------- a new county

    public function newEmpire(array $choices): EmpireState
    {
        $s = parent::newEmpire($choices);
        $l = $this->config['labour'];
        $skill = array_fill_keys(array_keys($l['mix']), (float)$l['start_skill']);
        $buildings = $s->buildings;
        foreach ($this->trait($s, 'start_buildings') ?? [] as $b) {
            $buildings[$b] = 1;
        }
        $s = $s->with([
            'buildings' => $buildings,
            'extra' => ['mix' => $l['mix'], 'skill' => $skill, 'approval' => (float)$this->config['approval']['start']]
                + $s->extra,
        ]);
        return $s->with(['workers' => $this->workers($s), 'unrest' => $this->step($this->approval($s))]);
    }

    /** The step on the unrest ladder for an approval rating. */
    public function step(float $approval): string
    {
        $levels = $this->unrestLevels();
        foreach ($this->config['approval']['steps'] as $i => $min) {
            if ($approval >= $min) {
                return $levels[$i];
            }
        }
        return $levels[count($levels) - 1];
    }

    /** How many people work each trade: the population split by the county's mix (the rest to the largest trade). */
    public function workers(EmpireState $s): array
    {
        $mix = $s->extra['mix'] ?? $this->config['labour']['mix'];
        $out = [];
        foreach ($mix as $job => $share) {
            $out[$job] = (int)floor($s->population * $share);
        }
        arsort($mix);
        $out[array_key_first($mix)] += $s->population - array_sum($out);
        return $out;
    }

    // ---------------------------------------------------------------- what may be built

    public function cannotBuild(EmpireState $state, string $building): ?string
    {
        if ($this->trait($state, 'no_building') === true) {
            return 'race';
        }
        return parent::cannotBuild($state, $building);
    }

    public function modifier(EmpireState $state, string $name, ?string $action = null): float
    {
        if ($name === 'build_cost' && $this->trait($state, 'free_buildings') === true) {
            return 0.0;
        }
        $m = parent::modifier($state, $name, $action);
        if (str_starts_with($name, 'upkeep.')) {
            $m *= 1 - $this->researchCut($state);
        }
        return $m;
    }

    /**
     * The engine's sources (race, buildings, settings) and the county's own: a people that builds for nothing (listed
     * under its race), and research's cut on every upkeep.
     */
    public function modifierSources(EmpireState $state): array
    {
        $out = parent::modifierSources($state);
        if ($this->trait($state, 'free_buildings') === true) {
            $out[] = ['kind' => 'race', 'key' => (string)$state->race, 'count' => 1,
                'modifiers' => ['build_cost' => 0.0]];
        }
        $cut = $this->researchCut($state);
        if ($cut > 0) {
            $mods = [];
            foreach ($this->upkeepResources() as $resource) {
                $mods["upkeep.$resource"] = 1 - $cut;
            }
            if ($mods !== []) {
                $out[] = ['kind' => 'rule', 'key' => 'research', 'count' => 1, 'modifiers' => $mods];
            }
        }
        return $out;
    }

    /**
     * Every resource some land, building or unit costs in upkeep.
     * @return list<string>
     */
    private function upkeepResources(): array
    {
        $out = [];
        $defs = [...array_values($this->landTypes()), ...array_values($this->buildings()),
            ...array_values($this->units())];
        foreach ($defs as $def) {
            foreach (array_keys($def['upkeep'] ?? []) as $resource) {
                $out[] = (string)$resource;
            }
        }
        return array_values(array_unique($out));
    }

    /** The share research takes off every upkeep: lore per acre x per_point, up to max_cut. */
    public function researchCut(EmpireState $s): float
    {
        $r = $this->config['research'];
        $acres = max(1, $s->totalLand());
        return min((float)$r['max_cut'], $s->resource($r['resource']) / $acres * (float)$r['per_point']);
    }

    public function approval(EmpireState $s): float
    {
        return (float)($s->extra['approval'] ?? $this->config['approval']['start']);
    }

    /** Housing: the engine's room, times 0.5 + approval / 100. */
    public function capacity(EmpireState $s): int
    {
        return (int)round(parent::capacity($s) * (0.5 + $this->approval($s) / 100));
    }

    // ---------------------------------------------------------------- the month

    /** First step of the month: a hiring action moves people into a trade; then everyone is put to work. */
    protected function explore(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $l = $this->config['labour'];
        $job = $c->action !== null ? ($l['hire_actions'][$c->action] ?? null) : null;
        if ($job !== null) {
            $mix = $s->extra['mix'] ?? $l['mix'];
            $skill = $s->extra['skill'] ?? [];
            $move = min((float)$l['hire_share'], 1 - $mix[$job]);
            $others = 1 - $mix[$job];
            if ($move > 0 && $others > 0) {
                foreach ($mix as $k => $share) {
                    $mix[$k] = $k === $job ? $share + $move : $share * (1 - $move / $others);
                }
                $hire = $this->hireSkill($s);
                $old = (float)($skill[$job] ?? $l['start_skill']);
                $skill[$job] = round(($old * ($mix[$job] - $move) + $hire * $move) / $mix[$job], 2);
                $s = $s->with(['extra' => ['mix' => $mix, 'skill' => $skill] + $s->extra]);
                $r->add('hired', ['job' => $job, 'people' => (int)round($s->population * $move)]);
            }
        }
        return parent::explore($s->with(['workers' => $this->workers($s)]), $c, $r);
    }

    private function hireSkill(EmpireState $s): float
    {
        $l = $this->config['labour'];
        return ($s->buildings['academy'] ?? 0) > 0 ? (float)$l['start_skill'] : (float)$l['hire_skill'];
    }

    /** The trades' output, skill and bonuses included, plus improvements, training, the bank and the mine. */
    protected function produce(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $gain = [];
        foreach ([[$this->landTypes(), $s->land], [$this->buildings(), $s->buildings]] as [$defs, $owned]) {
            foreach ($owned as $k => $n) {
                foreach ($defs[$k]['produces'] ?? [] as $target => $amount) {
                    $gain[$target] = ($gain[$target] ?? 0) + $n * $amount;
                }
            }
        }
        foreach ($s->workers as $job => $n) {
            $f = $this->jobFactor($s, $job);
            foreach ($this->jobs()[$job]['produces'] ?? [] as $target => $amount) {
                $gain[$target] = ($gain[$target] ?? 0) + $n * $amount * $f;
            }
        }
        $mine = $this->config['mine'];
        if (($s->buildings[$mine['building']] ?? 0) > 0) {
            $gain['silver'] = ($gain['silver'] ?? 0) + (float)$mine['silver'];
        }
        // The month's output goes to the stores, or to the troops for what is a unit
        $into = ['resources' => $s->resources, 'units' => $s->units];
        foreach ($gain as $target => $amount) {
            $made = (int)round($amount * $c->scale * $this->modifier($s, "production.$target", $c->action));
            if ($made > 0) {
                $pool = isset($this->resources()[$target]) ? 'resources' : 'units';
                $into[$pool][$target] = ($into[$pool][$target] ?? 0) + $made;
                $r->add('produced', ['target' => $target, 'amount' => $made]);
            }
        }
        ['resources' => $resources, 'units' => $units] = $into;

        $troops = $this->trait($s, 'troops') ?? [];
        foreach ($this->config['training'] as $building => $t) {
            $from = is_int($t['from']) ? ($troops[$t['from']] ?? null) : $t['from'];
            $to = is_int($t['to']) ? ($troops[$t['to']] ?? null) : $t['to'];
            if (($s->buildings[$building] ?? 0) < 1 || $from === null || $to === null) {
                continue;
            }
            $n = (int)floor(($units[$from] ?? 0) * (float)$t['share'] * $c->scale);
            if ($n > 0) {
                $units[$from] -= $n;
                $units[$to] = ($units[$to] ?? 0) + $n;
                $r->add('trained', ['from' => $from, 'to' => $to, 'amount' => $n]);
            }
        }

        $bank = $this->config['bank_interest'];
        if (($s->buildings[$bank['building']] ?? 0) > 0) {
            $interest = (int)round(min($resources['silver'] ?? 0, (int)$bank['max']) * (float)$bank['rate'] * $c->scale);
            if ($interest > 0) {
                $resources['silver'] = ($resources['silver'] ?? 0) + $interest;
                $r->add('interest', ['amount' => $interest]);
            }
        }
        return $s->with(['resources' => $resources, 'units' => $units]);
    }

    /** What one worker of a trade makes, as a share of the job's output: skill, people, improvements, approval. */
    public function jobFactor(EmpireState $s, string $job): float
    {
        $l = $this->config['labour'];
        $f = (float)($s->extra['skill'][$job] ?? $l['start_skill']) / 10;
        $f *= (float)($this->trait($s, 'jobs')[$job] ?? 1.0);
        foreach ($l['bonuses'] as $building => $bonus) {
            if (($s->buildings[$building] ?? 0) > 0) {
                $f *= (float)($bonus[$job] ?? 1.0) * (float)($bonus['all'] ?? 1.0);
            }
        }
        $approval = $this->approval($s);
        return $approval < 40 ? $f * (0.5 + $approval / 80) : $f;
    }

    /** Wages first, then the engine's upkeep. */
    protected function payUpkeep(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $wage = (float)$this->config['labour']['wage'] * (float)($this->trait($s, 'wage') ?? 1.0);
        $due = (int)round(array_sum($s->workers) * $wage * $c->scale * $this->modifier($s, 'upkeep.silver', $c->action));
        if ($due > 0) {
            $have = $s->resource('silver');
            $paid = min($have, $due);
            $s = $s->with(['resources' => ['silver' => $have - $paid] + $s->resources]);
            $r->add('wages', ['amount' => $paid]);
            if ($paid < $due) {
                $flags['unpaid'] = true;
                $r->add('unpaid', ['resource' => 'silver', 'short' => $due - $paid]);
            }
        }
        return parent::payUpkeep($s, $c, $r, $flags);
    }

    /** The engine's decay, except for stores an improvement keeps. */
    protected function decay(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $kept = [];
        foreach ($this->config['storage'] as $building => $resource) {
            if (($s->buildings[$building] ?? 0) > 0) {
                $kept[$resource] = $s->resource($resource);
            }
        }
        $after = parent::decay($s, $c, $r);
        return $kept === [] ? $after : $after->with(['resources' => $kept + $after->resources]);
    }

    /** Approval moves, skill rises, and approval sets the step on the ladder. */
    protected function unrest(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $a = $this->config['approval'];
        $owned = static fn(string $b): bool => ($s->buildings[$b] ?? 0) > 0;
        $target = (float)$a['drift_to'];
        foreach ($a['lasting'] as $b => $points) {
            $target += $owned($b) ? (float)$points : 0;
        }
        $now = $this->approval($s);
        $change = $now < $target ? min((float)$a['drift'], $target - $now) : -min((float)$a['drift'], $now - $target);
        foreach ($a['monthly'] as $b => $points) {
            $change += $owned($b) ? (float)$points : 0;
        }
        $loss = ($flags['hungry'] ? (float)$a['hungry'] : 0) + ($flags['unpaid'] ? (float)$a['unpaid'] : 0);
        foreach ($a['softens'] as $b => $share) {
            $loss *= $owned($b) ? (float)$share : 1;
        }
        $change = ($change - $loss) * $c->scale;
        $approval = round(max(0.0, min(100.0, $now + $change)), 2);

        $l = $this->config['labour'];
        $skill = $s->extra['skill'] ?? [];
        foreach ($l['mix'] as $job => $_) {
            $skill[$job] = round(min((float)$l['max_skill'],
                (float)($skill[$job] ?? $l['start_skill']) + (float)$l['skill_per_month'] * $c->scale), 2);
        }
        $s = $s->with(['extra' => ['approval' => $approval, 'skill' => $skill] + $s->extra]);

        $levels = $this->unrestLevels();
        $next = $this->step($approval);
        if ($next === $s->unrest) {
            return $s;
        }
        $was = array_search($s->unrest, $levels, true);
        $worse = $was !== false && array_search($next, $levels, true) > $was;
        $r->add($worse ? 'unrest_worse' : 'unrest_better', ['level' => $next]);
        return $s->with(['unrest' => $next]);
    }

    // ---------------------------------------------------------------- war

    /** Walls shield a share of what is taken; the sky hold hides most people from capture. */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        $takes = $this->attackTypes()[$type]['takes'] ?? null;
        $walls = $this->config['walls'];
        if (($defender->buildings[$walls['building']] ?? 0) > 0) {
            $share *= (float)$walls['share'];
        }
        $sky = $this->config['skyhold'];
        if ($takes === 'people' && ($defender->buildings[$sky['building']] ?? 0) > 0) {
            $share *= (float)$sky['people'];
        }
        return parent::battleOutcome($type, $battle, $share, $attacker, $defender);
    }

    // ---------------------------------------------------------------- the county's own config

    /** A trait of the county's people from `peoples`, or null. */
    public function trait(EmpireState $s, string $key): mixed
    {
        return $s->race === null ? null : ($this->config['peoples'][$s->race][$key] ?? null);
    }

    /** @return list<string> every problem with the county's own sections, as "path message" */
    private function checkOwn(array $c): array
    {
        $p = [];
        $jobs = array_keys($c['jobs'] ?? []);
        $buildings = array_keys($c['buildings'] ?? []);
        $l = $c['labour'] ?? null;
        if (!is_array($l)) {
            return ['labour is missing'];
        }
        $mix = $l['mix'] ?? null;
        if (!is_array($mix) || array_keys($mix) !== $jobs) {
            $p[] = 'labour.mix must give a share for every job, in the order of jobs';
        } elseif (abs(array_sum($mix) - 1) > 1e-9 || min($mix) < 0) {
            $p[] = 'labour.mix must be shares of 0 or more that add up to 1';
        }
        foreach (['wage', 'start_skill', 'hire_skill', 'max_skill', 'skill_per_month', 'hire_share'] as $k) {
            if (!is_int($l[$k] ?? null) && !is_float($l[$k] ?? null) || $l[$k] < 0) {
                $p[] = "labour.$k must be a number of 0 or more";
            }
        }
        foreach ($l['hire_actions'] ?? [] as $action => $job) {
            if (!isset($c['actions'][$action])) {
                $p[] = "labour.hire_actions.$action is not an action";
            }
            if (!in_array($job, $jobs, true)) {
                $p[] = "labour.hire_actions.$action must name a job";
            }
        }
        foreach ($l['bonuses'] ?? [] as $b => $bonus) {
            if (!in_array($b, $buildings, true)) {
                $p[] = "labour.bonuses.$b is not a building";
            }
            foreach ($bonus as $job => $v) {
                if ($job !== 'all' && !in_array($job, $jobs, true)) {
                    $p[] = "labour.bonuses.$b.$job is not a job";
                }
            }
        }
        foreach ($c['peoples'] ?? [] as $race => $t) {
            if (!isset($c['races'][$race])) {
                $p[] = "peoples.$race is not a race";
            }
            foreach ($t['jobs'] ?? [] as $job => $v) {
                if ($job !== 'mage' && !in_array($job, $jobs, true)) {
                    $p[] = "peoples.$race.jobs.$job is not a job";
                }
            }
            foreach ($t['start_buildings'] ?? [] as $b) {
                if (!in_array($b, $buildings, true)) {
                    $p[] = "peoples.$race.start_buildings.$b is not a building";
                }
            }
        }
        $a = $c['approval'] ?? null;
        if (!is_array($a)) {
            $p[] = 'approval is missing';
        } else {
            if (!is_array($a['steps'] ?? null) || count($a['steps']) !== count($c['unrest']['levels'] ?? []) - 1) {
                $p[] = 'approval.steps must give one threshold for every unrest level but the last';
            }
            foreach (['lasting', 'monthly', 'softens'] as $k) {
                foreach ($a[$k] ?? [] as $b => $v) {
                    if (!in_array($b, $buildings, true)) {
                        $p[] = "approval.$k.$b is not a building";
                    }
                }
            }
        }
        foreach ($c['storage'] ?? [] as $b => $res) {
            if (!in_array($b, $buildings, true) || !isset($c['resources'][$res])) {
                $p[] = "storage.$b must be a building that keeps a resource";
            }
        }
        foreach (['bank_interest', 'mine', 'walls', 'skyhold'] as $k) {
            if (!in_array($c[$k]['building'] ?? null, $buildings, true)) {
                $p[] = "$k.building is not a building";
            }
        }
        if (!isset($c['resources'][$c['research']['resource'] ?? ''])) {
            $p[] = 'research.resource is not a resource';
        }
        return $p;
    }
}
