<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Glassfalcon;

use RealmForge\Core\Random;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\ActionResult;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\Limits;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Engine\World;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;

/**
 * The Glass Falcon: the config ruleset plus the county's own rules, each set in its own config section. The engine
 * carries the rest: the workers, hired and laid off at will (`jobs`, with their skill and wages), the one improvement
 * at a time (`construction`), the debt that may wait (`upkeep`), the spell books and the day's limits (`op_groups`,
 * `op_limits`), the meters (approval and the army's quality) and the Falcon's title (`daily_titles`).
 *
 * - `labour`: what a worker makes besides its skill: `bonuses` (improvements that help a trade), the discontent
 *   that slows work below `discontent.below` approval, and the academy, whose hires start at `trained.skill`. The
 *   trade's `peoples` factor and the Falcon's gaze (+work, +scholars) come in too. A trade makes
 *     workers x its job output x skill / max x the people's trade factor x improvement bonuses x production modifier
 * - `peoples`: each people's trade factors, plus the troops and buildings they have. Dwarves build for nothing;
 *   wolfkin build nothing; the fey start with their glade and wellspring. A people's wage, attacks, spells, books and
 *   turns are modifiers of its race.
 * - `approval` (the approval meter, 0-100): drifts toward `drift_to` plus lasting bonuses, gains monthly bonuses
 *   and the +approval bonus, loses points for hunger and unpaid upkeep (`softens` halves the losses), sets the step
 *   on the unrest ladder and scales the room people have: room x (0.5 + approval / 100). The acres under improvements
 *   house no one.
 * - `research`: each point of lore per acre cuts every upkeep by `per_point`, up to `max_cut`.
 * - `storage`, `training`, `bank_interest`, `walls`, `skyhold`: improvements that stop decay, train troops a month,
 *   pay interest, shield goods from capture, and hide people from capture.
 * - `army_quality`: the quality meter scales how hard troops fight; every attack wears it down, an infirmary
 *   halves the wear, and it mends at home (the meter's own drift).
 * - `transit`: goods lost on the way in a deal or aid (unless the sender keeps wagons), and the quality troops bring
 *   when they come by trade.
 * - `pacts`: the uneven terms of open markets (the larger county's wages fall) and kinship (it grows with time
 *   and with the partner's size).
 * - `mercenaries`: the sellswords' hall and the share of days its county is offered a company.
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
        $buildings = $s->buildings;
        foreach ($this->trait($s, 'start_buildings') ?? [] as $b) {
            $buildings[$b] = 1;
        }
        $s = $s->with(['buildings' => $buildings]);
        return $s->with(['unrest' => $this->step($this->approval($s))]);
    }

    /** The step on the unrest ladder for an approval rating. */
    public function step(float $approval): string
    {
        $levels = $this->unrestLevels();
        foreach ($this->config['unrest']['thresholds'] as $i => $min) {
            if ($approval >= $min) {
                return $levels[$i];
            }
        }
        return $levels[count($levels) - 1];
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
     * Every resource some land, building or unit costs in upkeep, and every wage.
     * @return list<string>
     */
    private function upkeepResources(): array
    {
        $out = [];
        foreach ([...array_values($this->landTypes()), ...array_values($this->buildings()),
            ...array_values($this->units())] as $def) {
            foreach (array_keys($def['upkeep'] ?? []) as $resource) {
                $out[] = (string)$resource;
            }
        }
        foreach ($this->jobs() as $def) {
            foreach (array_keys($def['wage'] ?? []) as $resource) {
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
        return $s->meter('approval');
    }

    /**
     * Housing: the engine's room, less the acres improvements stand on (finished or being raised), times 0.5 +
     * approval / 100.
     */
    public function capacity(EmpireState $s): int
    {
        $room = (float)parent::capacity($s);
        $used = Limits::used($this, $s)['types'];
        foreach ($used as $type => $acres) {
            $room -= $acres * (float)($this->landTypes()[$type]['housing'] ?? 0) * $this->modifier($s, 'housing');
        }
        return (int)round(max(0.0, $room) * (0.5 + $this->approval($s) / 100));
    }

    // ---------------------------------------------------------------- the workers

    /** An academy lets a new hire start with the starting workers' skill; any other starts at the job's own. */
    public function onHire(EmpireState $state, string $job, int $count): float
    {
        $l = $this->config['labour']['trained'];
        return ($state->buildings[$l['building']] ?? 0) > 0 ? (float)$l['skill'] : parent::onHire($state, $job, $count);
    }

    /** What a worker of the trade makes as a share of the job's output: see jobFactor(). */
    protected function skillShare(EmpireState $s, string $job): float
    {
        return isset($this->jobs()[$job]['skill']) ? $this->jobFactor($s, $job) : parent::skillShare($s, $job);
    }

    /** Skill, people, improvements, approval and the Falcon's gaze: what one worker of a trade makes, as a share. */
    public function jobFactor(EmpireState $s, string $job): float
    {
        $l = $this->config['labour'];
        $f = parent::skillShare($s, $job);
        $f *= (float)($this->trait($s, 'jobs')[$job] ?? 1.0);
        foreach ($l['bonuses'] as $building => $bonus) {
            if (($s->buildings[$building] ?? 0) > 0) {
                $f *= (float)($bonus[$job] ?? 1.0) * (float)($bonus['all'] ?? 1.0);
            }
        }
        $approval = $this->approval($s);
        $d = $l['discontent'];
        if ($approval < $d['below']) {
            $f *= $d['floor'] + (1 - $d['floor']) * $approval / $d['below'];
        }
        $gaze = $this->bonus($s, '+work') + ($job === 'scientist' ? $this->bonus($s, '+scholars') : 0.0);
        return $f * (1 + $gaze);
    }

    // ---------------------------------------------------------------- the month

    /** The engine's output, then what the county trains, and the counting house's interest. */
    protected function produce(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $s = parent::produce($s, $c, $r);
        $resources = $s->resources;
        $units = $s->units;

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

    /** The engine's meters (the army's quality mends), then approval, which moves by the county's own rules. */
    protected function moveMeters(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $s = parent::moveMeters($s, $c, $r, $flags);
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
        $change += $this->bonus($s, '+approval');
        $loss = ($flags['hungry'] ? (float)$a['hungry'] : 0) + ($flags['unpaid'] ? (float)$a['unpaid'] : 0);
        foreach ($a['softens'] as $b => $share) {
            $loss *= $owned($b) ? (float)$share : 1;
        }
        $def = $this->meters()['approval'];
        $value = round(max((float)$def['min'], min((float)$def['max'], $now + ($change - $loss) * $c->scale)), 2);
        if (abs($value - $now) >= 0.00005) {
            $r->add('meter', ['meter' => 'approval', 'change' => round($value - $now, 4), 'value' => $value]);
        }
        return $s->with(['meters' => ['approval' => $value] + $s->meters]);
    }

    // ---------------------------------------------------------------- war

    /** The army fights as well as its quality, over the ladder's morale: from `floor` of it at 0 to all of it at 100. */
    public function battleMorale(EmpireState $state): float
    {
        $floor = (float)$this->config['army_quality']['floor'];
        return parent::battleMorale($state) * ($floor + (1 - $floor) * $state->meter('quality') / 100);
    }

    /**
     * Walls shield a share of what is taken; the sky hold hides most people from capture. Every attack wears the
     * attacker's army down, the more so for crushing a weak defence, and an infirmary halves it.
     */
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
        $out = parent::battleOutcome($type, $battle, $share, $attacker, $defender);
        $q = $this->config['army_quality'];
        $wear = (float)$q['wear'];
        $ratio = (float)($battle['attack'] ?? 0) / max(1.0, (float)($battle['defence'] ?? 0));
        if (($battle['won'] ?? false) && $ratio > (float)$q['overkill']) {
            $wear += min((float)$q['overkill_max'], ($ratio - (float)$q['overkill']) * (float)$q['overkill_wear']);
        }
        if (($attacker->buildings[$q['infirmary']['building']] ?? 0) > 0) {
            $wear *= (float)$q['infirmary']['share'];
        }
        $now = $out['attacker'];
        $def = $this->meters()['quality'];
        $left = round(max((float)$def['min'], $now->meter('quality') - $wear), 4);
        $out['attacker'] = $now->with(['meters' => ['quality' => $left] + $now->meters]);
        return $out;
    }

    // ---------------------------------------------------------------- magic

    /** Far sight never fails for a county that holds the Falcon's gaze (+sight). */
    public function opChance(string $op, float $ratio, EmpireState $caster, EmpireState $target): array
    {
        $out = parent::opChance($op, $ratio, $caster, $target);
        if ($op === 'scry' && $this->bonus($caster, '+sight') > 0) {
            $out['chance'] = 1.0;
        }
        return $out;
    }

    // ---------------------------------------------------------------- treaties and trade

    /**
     * What the uneven pacts give one side: open markets cut the wages of the county with more land (and of neither
     * when they are as large), and kinship makes people grow faster the nearer the partner's size is to double,
     * and the longer the pact has lasted.
     */
    public function treatyModifiers(string $type, string $role, array $me, array $partner, int $hoursHeld): array
    {
        $t = $this->config['pacts'];
        if ($type === 'freetrade' && $me['land'] > $partner['land']) {
            return ['wage' => (float)$t['freetrade']['larger_wage']];
        }
        if ($type === 'kinship') {
            $k = $t['kinship'];
            $ratio = max((float)$k['ratio_min'], min((float)$k['ratio_max'], $partner['land'] / max(1, $me['land'])));
            $days = min((int)$k['max_days'], intdiv($hoursHeld, 24));
            return ['growth' => 1 + (float)$k['per_ratio'] * $ratio + (float)$k['per_day'] * $days];
        }
        return [];
    }

    /**
     * Food, weapons and runes lose some on the way unless the sender keeps wagons; troops that come by trade or aid
     * bring the quality `transit.traded_quality` and bring the receiver's army down toward it.
     */
    public function onTransfer(array $goods, EmpireState $from, EmpireState $to, string $kind): array
    {
        $t = $this->config['transit'];
        $kept = ($from->buildings[$t['carried_by']] ?? 0) > 0;
        $arriving = 0;
        foreach ($goods as $item => $n) {
            if (isset($t['spoils'][$item]) && !$kept) {
                $goods[$item] = (int)floor($n * (1 - (float)$t['spoils'][$item]) + 1e-9);
            } elseif (isset($this->units()[$item])) {
                $arriving += $n;
            }
        }
        $goods = array_filter($goods);
        if ($arriving > 0) {
            $have = 0;
            foreach ($to->units as $unit => $n) {
                $have += ($this->units()[$unit]['role'] ?? 'military') === 'military' ? $n : 0;
            }
            $quality = ($to->meter('quality') * $have + (float)$t['traded_quality'] * $arriving) / ($have + $arriving);
            $to = $to->with(['meters' => ['quality' => round(min($to->meter('quality'), $quality), 4)] + $to->meters]);
        }
        return ['goods' => $goods, 'to' => $to];
    }

    // ---------------------------------------------------------------- the sellswords

    /** A county with a sellswords' hall is offered a company on some days (the rest get the offer's own chance). */
    public function offersFor(World $world, array $empires, Random $random): array
    {
        $m = $this->config['mercenaries'];
        $out = [];
        foreach ($empires as $id => $e) {
            if (($e['state']->buildings[$m['building']] ?? 0) > 0 && $random->between(0, 1) < (float)$m['chance']) {
                $out[] = ['empire' => $id, 'kind' => 'sellswords', 'params' => ['amount' => (int)$m['company']]];
            }
        }
        return $out;
    }

    /** Hiring sellswords (the action, or an offer that runs it): the company joins the army as it is. */
    public function perform(string $key, EmpireState $self, ?EmpireState $target, array $params, ActionContext $context): ActionResult
    {
        if ($key !== 'hire_sellswords') {
            return parent::perform($key, $self, $target, $params, $context);
        }
        $n = max(1, (int)($params['amount'] ?? 1));
        $unit = (string)$this->config['mercenaries']['unit'];
        $out = new ActionResult($self->with(['units' => [$unit => ($self->units[$unit] ?? 0) + $n] + $self->units]), $target);
        $out->notify('self', 'sellswords_hired', ['amount' => $n]);
        $out->result = ['sellswords' => $n];
        return $out;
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
        $units = array_keys($c['units'] ?? []);
        $number = static fn(mixed $v): bool => is_int($v) || is_float($v);

        $l = $c['labour'] ?? null;
        if (!is_array($l)) {
            return ['labour is missing'];
        }
        if (!in_array($l['trained']['building'] ?? null, $buildings, true) || !$number($l['trained']['skill'] ?? null)) {
            $p[] = 'labour.trained must name a building and the skill its hires start with';
        }
        $d = $l['discontent'] ?? null;
        if (!is_array($d) || !$number($d['below'] ?? null) || $d['below'] <= 0 || !$number($d['floor'] ?? null)
            || $d['floor'] < 0 || $d['floor'] > 1) {
            $p[] = 'labour.discontent must give `below` (above 0) and a `floor` from 0 to 1';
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
                if (!in_array($job, $jobs, true)) {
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
            foreach (['drift_to', 'drift', 'hungry', 'unpaid'] as $k) {
                if (!$number($a[$k] ?? null) || $a[$k] < 0) {
                    $p[] = "approval.$k must be a number of 0 or more";
                }
            }
            foreach (['lasting', 'monthly', 'softens'] as $k) {
                foreach ($a[$k] ?? [] as $b => $v) {
                    if (!in_array($b, $buildings, true)) {
                        $p[] = "approval.$k.$b is not a building";
                    }
                }
            }
        }
        if (!isset($c['meters']['approval']) || ($c['unrest']['meter'] ?? null) !== 'approval') {
            $p[] = 'meters.approval is needed, and unrest.meter must be approval';
        }
        foreach ($c['storage'] ?? [] as $b => $res) {
            if (!in_array($b, $buildings, true) || !isset($c['resources'][$res])) {
                $p[] = "storage.$b must be a building that keeps a resource";
            }
        }
        foreach (['bank_interest', 'walls', 'skyhold'] as $k) {
            if (!in_array($c[$k]['building'] ?? null, $buildings, true)) {
                $p[] = "$k.building is not a building";
            }
        }
        if (!isset($c['resources'][$c['research']['resource'] ?? ''])) {
            $p[] = 'research.resource is not a resource';
        }

        $q = $c['army_quality'] ?? null;
        if (!is_array($q) || !isset($c['meters']['quality'])) {
            $p[] = 'army_quality and meters.quality are needed';
        } else {
            foreach (['floor', 'wear', 'overkill', 'overkill_max', 'overkill_wear'] as $k) {
                if (!$number($q[$k] ?? null) || $q[$k] < 0) {
                    $p[] = "army_quality.$k must be a number of 0 or more";
                }
            }
            if (($q['floor'] ?? 0) > 1) {
                $p[] = 'army_quality.floor must be from 0 to 1';
            }
            if (!in_array($q['infirmary']['building'] ?? null, $buildings, true) || !$number($q['infirmary']['share'] ?? null)) {
                $p[] = 'army_quality.infirmary must name a building and the share of the wear it leaves';
            }
        }
        $t = $c['transit'] ?? null;
        if (!is_array($t) || !in_array($t['carried_by'] ?? null, $buildings, true) || !$number($t['traded_quality'] ?? null)) {
            $p[] = 'transit must name the building that carries goods safely and the quality traded troops bring';
        } else {
            foreach ($t['spoils'] ?? [] as $res => $share) {
                if (!isset($c['resources'][$res]) || !$number($share) || $share < 0 || $share > 1) {
                    $p[] = "transit.spoils.$res must be a resource and a share from 0 to 1";
                }
            }
        }
        $pacts = $c['pacts'] ?? null;
        if (!is_array($pacts) || !$number($pacts['freetrade']['larger_wage'] ?? null)) {
            $p[] = 'pacts.freetrade.larger_wage must be a number';
        }
        foreach (['ratio_min', 'ratio_max', 'per_ratio', 'per_day', 'max_days'] as $k) {
            if (!$number($pacts['kinship'][$k] ?? null) || $pacts['kinship'][$k] < 0) {
                $p[] = "pacts.kinship.$k must be a number of 0 or more";
            }
        }
        $m = $c['mercenaries'] ?? null;
        if (!is_array($m) || !in_array($m['building'] ?? null, $buildings, true) || !in_array($m['unit'] ?? null, $units, true)
            || !$number($m['chance'] ?? null) || $m['chance'] < 0 || $m['chance'] > 1
            || !is_int($m['company'] ?? null) || $m['company'] < 1) {
            $p[] = 'mercenaries must name the hall, the unit, a chance from 0 to 1 and the size of a company';
        }
        if (!isset($c['ruleset_actions']['hire_sellswords']) || !isset($c['offers']['sellswords'])) {
            $p[] = 'the hire_sellswords action and the sellswords offer are needed';
        }
        return $p;
    }
}
