<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Sovereign;

use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;

/**
 * Sovereign Stars: the config ruleset plus the star empire's own rules, each read from its own config section.
 *
 * - `inflation`: craft cost and every upkeep grow with the empire, by `unit_cost` and `upkeep` for each planet over
 *   `base` (never below `floor`). The planet market's own price already rises per planet held.
 * - `earnings`: tourism and urban trade pay credits a planet, times the step of the ladder; tourism also falls with
 *   pollution. Research lifts them like other planet output.
 * - `people`: births (urban worlds and the people), immigration (education worlds, less as worlds fill and tax
 *   rises), deaths and emigration (more as worlds fill and with pollution), each scaled by the ladder.
 * - `pollution`: petroleum worlds pollute, anti-pollution worlds clean; the share of polluted worlds.
 * - `research`: research worlds lift planet output, up to a cap.
 * - `command`: the command ship grows each year and strengthens one kind of craft, up to double.
 * - `housing`: government worlds house generals and agents; none can be trained past the room.
 * - `escorts`: an invasion's soldiers need generals and its fighters carriers; the rest stay home.
 * - `ladder`: hunger, unpaid bills and riotous tax push the empire down the ladder, a quiet year lifts it, and from
 *   `civil_war_from` down civil war costs planets and people each year.
 */
class SovereignRuleset extends ConfigRuleset
{
    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = $this->problems($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    /** The index of the empire's step on the ladder (0 = peaceful). */
    public function rung(EmpireState $s): int
    {
        $i = array_search($s->unrest, $this->unrestLevels(), true);
        return $i === false ? 0 : (int)$i;
    }

    /** How much bigger than `inflation.base` planets the empire is, as a factor on a rate. */
    public function sizeFactor(EmpireState $s, float $rate): float
    {
        $i = $this->config['inflation'];
        return max((float)$i['floor'], 1 + $rate * ($s->totalLand() - (int)$i['base']));
    }

    /** The share of the empire's worlds left polluted (0 to 1). */
    public function pollution(EmpireState $s): float
    {
        $p = $this->config['pollution'];
        $points = ($s->land['petroleum'] ?? 0) * $p['per_petroleum'] - ($s->land['antipollution'] ?? 0) * $p['cleared'];
        $planets = $s->totalLand();
        return $planets > 0 ? min(1.0, max(0.0, $points / $planets)) : 0.0;
    }

    /** Research's lift on planet output, as a factor. */
    public function researchLift(EmpireState $s): float
    {
        $r = $this->config['research'];
        return 1 + min((float)$r['max'], ($s->land['research'] ?? 0) * (float)$r['per_world']);
    }

    public function modifier(EmpireState $state, string $name, ?string $action = null): float
    {
        $m = parent::modifier($state, $name, $action);
        foreach ($this->ruleFactors($state, $name) as $factor) {
            $m *= $factor;
        }
        return $m;
    }

    /**
     * The engine's sources (race, buildings, settings) and the empire's own rules: the size inflation on unit costs
     * and upkeep, and research's lift on credits and food.
     */
    public function modifierSources(EmpireState $state): array
    {
        $out = parent::modifierSources($state);
        $names = ['unit_cost', 'production.credits', 'production.food'];
        $defs = [...array_values($this->landTypes()), ...array_values($this->buildings()),
            ...array_values($this->units())];
        foreach ($defs as $def) {
            foreach (array_keys($def['upkeep'] ?? []) as $resource) {
                $names[] = "upkeep.$resource";
            }
        }
        $rules = [];
        foreach (array_unique($names) as $name) {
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
     * What each of the empire's own rules multiplies a modifier by now, keyed by rule (inflation, research).
     * modifier() applies all of them; modifierSources() lists them.
     * @return array<string,float>
     */
    private function ruleFactors(EmpireState $state, string $name): array
    {
        $inflation = $this->config['inflation'];
        return match (true) {
            $name === 'unit_cost' => ['inflation' => $this->sizeFactor($state, (float)$inflation['unit_cost'])],
            str_starts_with($name, 'upkeep.')
                => ['inflation' => $this->sizeFactor($state, (float)$inflation['upkeep'])],
            $name === 'production.credits', $name === 'production.food' => ['research' => $this->researchLift($state)],
            default => [],
        };
    }

    /** Light cruisers come only from research; generals and agents need room on the government worlds. */
    public function mayTrain(EmpireState $state, string $unit): bool
    {
        if ($unit === 'light' || !parent::mayTrain($state, $unit)) {
            return false;
        }
        $h = $this->config['housing'];
        if (!isset($h['units'][$unit])) {
            return true;
        }
        $used = 0.0;
        foreach ($h['units'] as $u => $perWorld) {
            $used += ($state->units[$u] ?? 0) / $perWorld;
        }
        return $used < ($state->land[$h['land']] ?? 0);
    }

    // ---------------------------------------------------------------- the year

    protected function produce(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $s = parent::produce($s, $c, $r);
        $rung = $this->rung($s);
        $clean = 1.0;
        $credits = 0.0;
        foreach ($this->config['earnings'] as $land => $e) {
            $worlds = $s->land[$land] ?? 0;
            if ($worlds > 0) {
                $clean = isset($e['pollution']) ? max(0.0, 1 - $e['pollution'] * $this->pollution($s)) : 1.0;
                $credits += $worlds * $e['credits'] * $e['ladder'][$rung] * $clean;
            }
        }
        $earned = (int)round($credits * $c->scale * $this->modifier($s, 'production.credits', $c->action));
        $money = (string)$this->resourceWithRole('money');
        $add = [];
        if ($earned > 0) {
            $add[$money] = $s->resource($money) + $earned;
            $r->add('earnings', ['amount' => $earned]);
        }
        $cmd = $this->config['command'];
        $ship = $s->resource($cmd['resource']);
        if ($ship < $cmd['max']) {
            $add[$cmd['resource']] = min((int)$cmd['max'], $ship + (int)round($cmd['per_year'] * $c->scale));
        }
        return $add === [] ? $s : $s->with(['resources' => $add + $s->resources]);
    }

    /** @param array{hungry:bool,unpaid:bool} $flags */
    protected function grow(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $p = $this->config['people'];
        $pop = $s->population;
        $room = max(1, $this->capacity($s));
        $full = $pop / $room;
        $calm = (float)$p['ladder'][$this->rung($s)];
        $taxPull = max(0.0, 1 - max(0, $s->taxRate - $p['tax_par']) * $p['tax_drag']);
        $born = (($s->land['urban'] ?? 0) * $p['births_per_urban'] + $pop * $p['birth_rate']) * $calm;
        $came = $flags['hungry'] ? 0.0
            : ($s->land['education'] ?? 0) * $p['immigrants_per_school'] * max(0.0, 1 - $full * $p['crowding_drag'])
                * $taxPull * $calm;
        $died = $pop * $p['death_rate'];
        $left = $pop * $full * $p['emigration'] * (1 + $this->pollution($s) * $p['pollution_flight'])
            * (2 - $calm);
        $moves = array_map(static fn(float $v): int => (int)round($v * $c->scale),
            ['born' => $born, 'came' => $came, 'died' => $died, 'left' => $left]);
        $change = $moves['born'] + $moves['came'] - $moves['died'] - $moves['left'];
        if ($pop + $change > $room) {
            $change -= (int)round(($pop + $change - $room) * $this->config['population']['overcrowd_loss']);
        }
        $r->add('people', $moves + ['change' => $change]);
        return $change === 0 ? $s : $s->with(['population' => max(0, $pop + $change)]);
    }

    /** @param array{hungry:bool,unpaid:bool} $flags */
    protected function unrest(EmpireState $s, TickContext $c, TickReport $r, array &$flags): EmpireState
    {
        $l = $this->config['ladder'];
        $levels = $this->unrestLevels();
        $from = $this->rung($s);
        $calmed = ($s->land['government'] ?? 0) >= $s->totalLand() * $l['calming_ratio'];
        $steps = ($flags['hungry'] ? $l['hungry'] : 0)
            + ($flags['unpaid'] && !$calmed ? $l['unpaid'] : 0)
            + ($s->taxRate > $l['riot_tax'] ? 1 : 0);
        $to = $steps > 0 ? min(count($levels) - 1, $from + $steps) : max(0, $from - 1);
        if ($to !== $from) {
            $r->add($to > $from ? 'unrest_worse' : 'unrest_better', ['level' => $levels[$to]]);
            $s = $s->with(['unrest' => $levels[$to]]);
        }
        $war = $to - (int)$l['civil_war_from'] + 1;
        if ($war <= 0) {
            return $s;
        }
        $cut = $war * (float)$l['civil_war_loss'];
        $land = array_map(static fn(int $n): int => $n - (int)floor($n * $cut), $s->land);
        $people = (int)floor($s->population * $cut);
        $r->add('civil_war', ['planets' => $s->totalLand() - array_sum($land), 'people' => $people]);
        return $s->with(['land' => $land, 'population' => $s->population - $people]);
    }

    // ---------------------------------------------------------------- battle

    /**
     * An invasion's power, less the soldiers no general leads and the fighters no carrier lifts, plus what the command
     * ship adds to its cruisers. An ambush is soldiers alone and needs no generals.
     */
    public function attackPower(string $type, float $power, EmpireState $attacker, EmpireState $defender): float
    {
        if ($type !== 'invasion') {
            return $power;
        }
        $units = $this->units();
        $strength = $this->modifier($attacker, 'attack');
        foreach ($this->config['escorts'] as $craft => [$escort, $each]) {
            $idle = max(0, ($attacker->units[$craft] ?? 0) - ($attacker->units[$escort] ?? 0) * $each);
            $power -= $idle * $units[$craft]['attack'] * $strength;
        }
        $cmd = $this->config['command'];
        $boost = min(1.0, $attacker->resource($cmd['resource']) / $cmd['max']);
        $power += ($attacker->units[$cmd['unit']] ?? 0) * $units[$cmd['unit']]['attack'] * $strength * $boost;
        return max(0.0, $power);
    }

    /**
     * A won invasion also carries off the attack's share of the target's credits. A won ambush takes nobody: it costs
     * the target a twentieth of its soldiers and a step down the ladder.
     */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        if ($type === 'ambush') {
            $out = ['attacker' => $attacker, 'defender' => $defender, 'gains' => [], 'destroyed' => [], 'effects' => []];
            if ($battle['won']) {
                $levels = $this->unrestLevels();
                $soldiers = $defender->units['soldier'] ?? 0;
                $lost = (int)floor($soldiers * 0.05);
                $out['defender'] = $defender->with([
                    'unrest' => $levels[min(count($levels) - 1, $this->rung($defender) + 1)],
                    'units' => ['soldier' => $soldiers - $lost] + $defender->units,
                ]);
                $out['destroyed'] = ['soldier' => $lost];
            }
            return $out;
        }
        $out = parent::battleOutcome($type, $battle, $share, $attacker, $defender);
        if ($type !== 'invasion' || !$battle['won']) {
            return $out;
        }
        $money = (string)$this->resourceWithRole('money');
        $loot = (int)floor($out['defender']->resource($money) * $share);
        if ($loot > 0) {
            $out['defender'] = $out['defender']->with(['resources' => [$money => $out['defender']->resource($money) - $loot]
                + $out['defender']->resources]);
            $out['attacker'] = $out['attacker']->with(['resources' => [$money => $out['attacker']->resource($money) + $loot]
                + $out['attacker']->resources]);
            $out['gains'][$money] = $loot;
        }
        return $out;
    }

    // ---------------------------------------------------------------- the empire's own sections

    /**
     * What is wrong with the sections of the empire's own: every number in its range, every land, unit and resource
     * named one that exists, and every ladder list as long as the ladder.
     *
     * @return list<string>
     */
    private function problems(array $c): array
    {
        $out = [];
        $rungs = count($c['unrest']['levels'] ?? []);
        $lands = array_keys($c['land']['types'] ?? []);
        $units = array_keys($c['units'] ?? []);
        $numbers = [
            'inflation' => ['base', 'unit_cost', 'upkeep', 'floor'],
            'people' => ['births_per_urban', 'birth_rate', 'immigrants_per_school', 'crowding_drag', 'tax_par', 'tax_drag',
                'death_rate', 'emigration', 'pollution_flight'],
            'pollution' => ['per_petroleum', 'cleared'],
            'research' => ['per_world', 'max'],
            'command' => ['per_year', 'max'],
            'ladder' => ['hungry', 'unpaid', 'calming_ratio', 'riot_tax', 'civil_war_from', 'civil_war_loss'],
        ];
        foreach ($numbers as $section => $keys) {
            if (!is_array($c[$section] ?? null)) {
                $out[] = "$section is missing";
                continue;
            }
            foreach ($keys as $k) {
                $v = $c[$section][$k] ?? null;
                if ((!is_int($v) && !is_float($v)) || $v < 0) {
                    $out[] = "$section.$k must be a number of 0 or more";
                }
            }
        }
        $ladders = ['people.ladder' => $c['people']['ladder'] ?? null];
        foreach ($c['earnings'] ?? [] as $land => $e) {
            if (!in_array($land, $lands, true)) {
                $out[] = "earnings.$land is not a land type";
            }
            if (!is_int($e['credits'] ?? null) && !is_float($e['credits'] ?? null)) {
                $out[] = "earnings.$land.credits must be a number";
            }
            $ladders["earnings.$land.ladder"] = $e['ladder'] ?? null;
        }
        foreach ($ladders as $path => $list) {
            if (!is_array($list) || count($list) !== $rungs) {
                $out[] = "$path must give one number for every unrest level";
            }
        }
        if (!isset($c['resources'][$c['command']['resource'] ?? ''])) {
            $out[] = 'command.resource is not a resource';
        }
        if (!in_array($c['command']['unit'] ?? null, $units, true)) {
            $out[] = 'command.unit is not a unit';
        }
        if (!in_array($c['housing']['land'] ?? null, $lands, true)) {
            $out[] = 'housing.land is not a land type';
        }
        foreach ($c['housing']['units'] ?? [] as $u => $n) {
            if (!in_array($u, $units, true) || !is_int($n) || $n < 1) {
                $out[] = "housing.units.$u must be a unit and a whole number above 0";
            }
        }
        foreach ($c['escorts'] ?? [] as $u => $pair) {
            if (!in_array($u, $units, true) || !is_array($pair) || !in_array($pair[0] ?? null, $units, true)
                || !is_int($pair[1] ?? null) || $pair[1] < 1) {
                $out[] = "escorts.$u must be a unit, with an escort unit and how many each escort covers";
            }
        }
        if (($c['ladder']['civil_war_from'] ?? 0) >= $rungs) {
            $out[] = 'ladder.civil_war_from must be a step on the ladder';
        }
        return $out;
    }
}
