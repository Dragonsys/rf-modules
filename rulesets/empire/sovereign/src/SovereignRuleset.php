<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Sovereign;

use RealmForge\Core\Random;
use RealmForge\Engine\Battle;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Engine\World;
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
 * - `fuel_prices`: a fuel world earns its constant over the share of the galaxy's planets that are fuel worlds.
 * - `research`: research worlds lift planet output, up to a cap, and may make a discovery in a year (`discoveries`).
 * - `command`: the command ship grows each year and strengthens one kind of craft, up to double.
 * - `housing`: government worlds house generals and agents; none can be trained past the room.
 * - `escorts` and `mothership`: an invasion's soldiers need generals and its fighters tenders, or the mothership;
 *   the rest stay home. `engagements` says which attacks need that cover and which are fought on the three fronts.
 * - `callup`: the draft, the extra marines an invaded empire raises from its people for that battle.
 * - `superweapons`: what a hit of each bomb does, and its chance of being a dud. `black_market`: who is offered one.
 * - `ransom`: an op that also takes a share of a safe resource (the bank deposits).
 * - `overseer_share`: how much of the overseer's daily payout each step of the ladder draws.
 * - `ladder`: hunger, unpaid bills and riotous tax push the empire down the ladder, a quiet year lifts it, and from
 *   `civil_war_from` down civil war costs planets and people each year.
 */
class SovereignRuleset extends ConfigRuleset
{
    /** True on the copy of this ruleset that fights an attack as one battle, with no fronts (see fight()). */
    private bool $flat = false;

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

    /** What the command ship adds to its craft's attack, from 0 (not begun) to 1 (finished: they hit twice as hard). */
    public function commandBoost(EmpireState $s): float
    {
        $cmd = $this->config['command'];
        return min(1.0, max(0.0, $s->resource($cmd['resource']) / $cmd['max']));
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
     * and upkeep, research's lift on credits and food, and the command ship's lift on its craft's attack.
     */
    public function modifierSources(EmpireState $state): array
    {
        $out = parent::modifierSources($state);
        $names = ['unit_cost', 'production.credits', 'production.food', 'attack.' . $this->config['command']['unit']];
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
     * What each of the empire's own rules multiplies a modifier by now, keyed by rule (inflation, research, command).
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
            $name === 'attack.' . $this->config['command']['unit'] => ['command' => 1 + $this->commandBoost($state)],
            default => [],
        };
    }

    /** Generals and agents need room on the government worlds; whether a craft may be bought at all is its `buyable`. */
    public function mayTrain(EmpireState $state, string $unit): bool
    {
        if (!parent::mayTrain($state, $unit)) {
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
        return $this->discover($add === [] ? $s : $s->with(['resources' => $add + $s->resources]), $c, $r);
    }

    /**
     * The laboratories' chance find: each laboratory world has `research.discoveries.chance` each year (a year being a
     * whole tick; a part of one scales it down). One roll of the dice says whether the labs found anything, a second
     * picks what, by weight, from the finds that still fit: a find that gives a craft already at its `max` (the
     * mothership, one only) is left out. Nothing is rolled without a laboratory world.
     */
    private function discover(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $labs = $s->land['research'] ?? 0;
        if ($labs < 1) {
            return $s;
        }
        $d = $this->config['research']['discoveries'];
        $chance = 1 - (1 - (float)$d['chance']) ** ($labs * $c->scale);
        if ($c->random->between(0.0, 1.0) >= $chance) {
            return $s;
        }
        $open = [];
        foreach ($d['list'] as $key => $find) {
            $full = false;
            foreach ($find['units'] ?? [] as $unit => $n) {
                $max = $this->units()[$unit]['max'] ?? null;
                $full = $full || ($max !== null && ($s->units[$unit] ?? 0) >= $max);
            }
            if (!$full) {
                $open[$key] = $find;
            }
        }
        if ($open === []) {
            return $s;
        }
        $pick = $c->random->between(0.0, (float)array_sum(array_column($open, 'weight')));
        $found = (string)array_key_first($open);
        foreach ($open as $key => $find) {
            $found = (string)$key;
            $pick -= $find['weight'];
            if ($pick <= 0) {
                break;
            }
        }
        $units = $s->units;
        $resources = $s->resources;
        $amount = 0;
        foreach ($open[$found]['units'] ?? [] as $unit => $n) {
            $max = $this->units()[$unit]['max'] ?? null;
            $got = $max === null ? $n : min($n, $max - ($units[$unit] ?? 0));
            $units[$unit] = ($units[$unit] ?? 0) + $got;
            $amount += $got;
        }
        foreach ($open[$found]['resources'] ?? [] as $resource => $n) {
            $resources[$resource] = ($resources[$resource] ?? 0) + $n;
            $amount += $n;
        }
        $r->add("discovery_$found", ['amount' => $amount]);
        return $s->with(['units' => $units, 'resources' => $resources]);
    }

    /**
     * What one acre of land makes. A fuel world's credits are the constant over the share of all the planets in the
     * galaxy that are fuel worlds, kept between a floor and a ceiling: oil is dear when it is rare and cheap when every
     * empire has wells. With no round numbers yet (a forecast, a test) it earns what its `produces` says.
     */
    public function landOutput(EmpireState $state, string $landType, array $produces, TickContext $context): array
    {
        $f = $this->config['fuel_prices'];
        $all = $context->world->totalLand();
        $fuel = $context->world->land[$f['land']] ?? 0;
        if ($landType !== $f['land'] || $all < 1 || $fuel < 1) {
            return $produces;
        }
        $price = max((float)$f['min'], min((float)$f['max'], (float)$f['constant'] * $all / $fuel));
        return [$f['resource'] => round($price, 2)] + $produces;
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

    /** The engine's combat settings; the copy that fights without fronts (see fight()) has none. */
    public function combat(): array
    {
        $combat = parent::combat();
        if ($this->flat) {
            $combat['fronts'] = [];
        }
        return $combat;
    }

    /**
     * An invasion is fought on the three fronts of `combat.fronts`; the other attacks (the raid by marines, a hunt on
     * a pirate band) are one plain battle, so they are fought by a copy of this ruleset with no fronts, because the
     * engine's fronts are for every attack that has a battle. The attacks of `engagements.escorts` first leave at
     * home the marines no commander leads and the strikecraft no tender carries (the mothership carries a hundred
     * thousand); the command ship's lift on the cruisers is the modifier `attack.<unit>`.
     */
    public function fight(string $type, EmpireState $attacker, array $sent, EmpireState $defender, Random $random): array
    {
        $e = $this->config['engagements'];
        if (in_array($type, $e['escorts'], true)) {
            $sent = $this->covered($attacker, $sent);
        }
        $ruleset = $this;
        if (!in_array($type, $e['fronts'], true)) {
            $ruleset = clone $this;
            $ruleset->flat = true;
        }
        return (new Battle($ruleset, $random))->fight($attacker, $sent, $defender, $type);
    }

    /**
     * What an attacker's escorts let it send: each escorted craft up to what its commanders or tenders cover (and the
     * mothership, which carries its own hundred thousand).
     * @param array<string,int> $sent @return array<string,int>
     */
    public function covered(EmpireState $attacker, array $sent): array
    {
        $ship = $this->config['mothership'];
        foreach ($this->config['escorts'] as $craft => [$escort, $each]) {
            if (!isset($sent[$craft])) {
                continue;
            }
            $room = ($attacker->units[$escort] ?? 0) * $each;
            if ($craft === $ship['carries']) {
                $room += ($attacker->units[$ship['unit']] ?? 0) * $ship['count'];
            }
            $sent[$craft] = min($sent[$craft], $room);
        }
        return array_filter($sent, static fn(int $n): bool => $n > 0);
    }

    /**
     * The draft: an empire that is invaded calls up its draft rate's share of its people as extra marines for that
     * battle, `callup.per_million` for each million. Other attacks do not call them up.
     */
    public function extraDefenders(string $type, EmpireState $defender): array
    {
        $c = $this->config['callup'];
        if (!in_array($type, $c['types'], true)) {
            return [];
        }
        $rate = (int)$this->setting($defender, $c['setting']);
        $n = (int)floor($defender->population * $rate / 100 * $c['per_million'] + 1e-9);
        return $n > 0 ? [$c['unit'] => $n] : [];
    }

    /**
     * After the battle: the drafted that died, and the share of the survivors who stay in the ranks (`keep`), leave the
     * people (a million for each hundred, rounded up); the other survivors go home as people again.
     */
    public function settleExtraDefenders(string $type, EmpireState $defender, array $extra, array $survivors): EmpireState
    {
        $c = $this->config['callup'];
        $unit = (string)$c['unit'];
        $alive = $survivors[$unit] ?? 0;
        $stay = (int)floor($alive * (float)$c['keep']);
        $gone = ($extra[$unit] ?? 0) - $alive + $stay;
        $people = (int)ceil($gone / $c['per_million']);
        return $defender->with([
            'population' => max(0, $defender->population - $people),
            'units' => [$unit => ($defender->units[$unit] ?? 0) + $stay] + $defender->units,
        ]);
    }

    /**
     * A won invasion also carries off the attack's share of the target's credits. A won ambush takes nobody: it costs
     * the target a twentieth of its soldiers and a step down the ladder. A superweapon does what its entry in
     * `superweapons` says (weaponOutcome()).
     */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        if (isset($this->config['superweapons'][$type])) {
            return $this->weaponOutcome($this->config['superweapons'][$type], $battle, $share, $attacker, $defender);
        }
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

    /**
     * One hit of a superweapon. The battle's dice roll (0 to 1) below the weapon's `dud` makes it a dud, which does
     * nothing (the bomb is spent all the same). Nothing stops a bomb. Otherwise each damage is a multiple of the attack
     * type's `share`: `land` (that share of every kind of planet turns into `becomes`, at most `max` planets in all),
     * `people`, `resources` (resource => multiple), `units` (unit => multiple), `order` (steps down the ladder) and the
     * timed `effects`.
     * @param array<string,mixed> $w @param array<string,mixed> $battle
     * @return array{attacker:EmpireState, defender:EmpireState, gains:array<string,int>, destroyed:array<string,int>, effects:list<array<string,mixed>>}
     */
    private function weaponOutcome(array $w, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        $out = ['attacker' => $attacker, 'defender' => $defender, 'gains' => [], 'destroyed' => [], 'effects' => []];
        if (($battle['roll'] ?? 1.0) < (float)$w['dud']) {
            return $out;
        }
        $out['effects'] = array_values($w['effects'] ?? []);
        $changes = [];
        if (isset($w['land'])) {
            $into = (string)$w['land']['becomes'];
            $left = (int)$w['land']['max'];
            $land = $defender->land;
            foreach ($land as $key => $acres) {
                $lost = $key === $into ? 0 : min($left, (int)floor($acres * min(1.0, $share * (float)$w['land']['share']) + 1e-9));
                if ($lost > 0) {
                    $land[$key] = $acres - $lost;
                    $land[$into] = ($land[$into] ?? 0) + $lost;
                    $out['destroyed'][$key] = $lost;
                    $left -= $lost;
                }
            }
            $changes['land'] = $land;
        }
        if (isset($w['people'])) {
            $dead = (int)floor($defender->population * min(1.0, $share * (float)$w['people']) + 1e-9);
            if ($dead > 0) {
                $changes['population'] = $defender->population - $dead;
                $out['destroyed']['population'] = $dead;
            }
        }
        foreach (['resources' => $defender->resources, 'units' => $defender->units] as $field => $held) {
            foreach ($w[$field] ?? [] as $key => $multiple) {
                $lost = (int)floor(($held[$key] ?? 0) * min(1.0, $share * (float)$multiple) + 1e-9);
                if ($lost > 0) {
                    $changes[$field] = ($changes[$field] ?? $held);
                    $changes[$field][$key] = $held[$key] - $lost;
                    $out['destroyed'][$key] = $lost;
                }
            }
        }
        if (isset($w['order'])) {
            $levels = $this->unrestLevels();
            $changes['unrest'] = $levels[min(count($levels) - 1, $this->rung($defender) + (int)$w['order'])];
        }
        $out['defender'] = $defender->with($changes);
        return $out;
    }

    // ---------------------------------------------------------------- covert work, the overseer and the black market

    /**
     * A successful hostage op also takes the share of a safe store its `ransom` entry names (the bank deposits, which
     * no other attack or op can reach), as much of it as it takes of the credits.
     */
    public function opOutcome(string $op, bool $success, float $ratio, EmpireState $caster, EmpireState $target): array
    {
        $out = parent::opOutcome($op, $success, $ratio, $caster, $target);
        $store = $this->config['ransom'][$op] ?? null;
        if (!$success || $store === null) {
            return $out;
        }
        $taken = (int)floor($target->resource($store) * (float)$this->config['ops'][$op]['share'] + 1e-9);
        if ($taken > 0) {
            $out['target'] = $target->with(['resources' => [$store => $target->resource($store) - $taken] + $target->resources]);
            $out['caster'] = $caster->with(['resources' => [$store => $caster->resource($store) + $taken] + $caster->resources]);
            $out['result'] = ['ransom' => [$store => $taken]];
        }
        return $out;
    }

    /** A calm empire draws more of the overseer's daily payout than a restless one (`overseer_share.order`). */
    public function sharedTaxShare(EmpireState $state): float
    {
        return (float)$this->config['overseer_share']['order'][$this->rung($state)];
    }

    /**
     * The black market: each day an empire with more operatives than `agents_per_planet` times its planets may be
     * offered each bomb of `black_market.offers` for a day, each with its own chance (one roll each).
     */
    public function offersFor(World $world, array $empires, Random $random): array
    {
        $m = $this->config['black_market'];
        $out = [];
        foreach ($empires as $id => $e) {
            if (($e['state']->units[$m['unit']] ?? 0) <= $e['state']->totalLand() * (float)$m['agents_per_planet']) {
                continue;
            }
            foreach ($m['offers'] as $kind => $chance) {
                if ($random->between(0.0, 1.0) < $chance) {
                    $out[] = ['empire' => $id, 'kind' => (string)$kind];
                }
            }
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
        $resources = array_keys($c['resources'] ?? []);
        $attacks = array_keys($c['attack_types'] ?? []);
        $numbers = [
            'inflation' => ['base', 'unit_cost', 'upkeep', 'floor'],
            'people' => ['births_per_urban', 'birth_rate', 'immigrants_per_school', 'crowding_drag', 'tax_par', 'tax_drag',
                'death_rate', 'emigration', 'pollution_flight'],
            'pollution' => ['per_petroleum', 'cleared'],
            'research' => ['per_world', 'max'],
            'command' => ['per_year', 'max'],
            'ladder' => ['hungry', 'unpaid', 'calming_ratio', 'riot_tax', 'civil_war_from', 'civil_war_loss'],
            'fuel_prices' => ['constant', 'min', 'max'],
            'callup' => ['per_million', 'keep'],
            'mothership' => ['count'],
            'black_market' => ['agents_per_planet'],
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
        $ladders = ['people.ladder' => $c['people']['ladder'] ?? null, 'overseer_share.order' => $c['overseer_share']['order'] ?? null];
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
        return [...$out, ...$this->fieldProblems($c, $lands, $units, $resources, $attacks)];
    }

    /**
     * The checks of the newer sections, which name items of other sections: the fuel price, the mothership, the
     * engagements, the draft, the discoveries, the superweapons, the black market and the ransom.
     *
     * @param array<string,mixed> $c @param list<string|int> $lands @param list<string|int> $units
     * @param list<string|int> $resources @param list<string|int> $attacks
     * @return list<string>
     */
    private function fieldProblems(array $c, array $lands, array $units, array $resources, array $attacks): array
    {
        $out = [];
        if (!in_array($c['fuel_prices']['land'] ?? null, $lands, true)) {
            $out[] = 'fuel_prices.land is not a land type';
        }
        if (!in_array($c['fuel_prices']['resource'] ?? null, $resources, true)) {
            $out[] = 'fuel_prices.resource is not a resource';
        }
        if (($c['fuel_prices']['min'] ?? 0) > ($c['fuel_prices']['max'] ?? 0) || ($c['fuel_prices']['constant'] ?? 0) <= 0) {
            $out[] = 'fuel_prices needs a constant above 0 and a min no more than the max';
        }
        foreach (['unit', 'carries'] as $k) {
            if (!in_array($c['mothership'][$k] ?? null, $units, true)) {
                $out[] = "mothership.$k is not a unit";
            }
        }
        foreach (['escorts', 'fronts'] as $k) {
            foreach ($c['engagements'][$k] ?? [] as $type) {
                if (!in_array($type, $attacks, true)) {
                    $out[] = "engagements.$k.$type is not an attack type";
                }
            }
        }
        if (!is_array($c['engagements']['escorts'] ?? null) || !is_array($c['engagements']['fronts'] ?? null)) {
            $out[] = 'engagements must list the escorts and the fronts';
        }
        if (!isset($c['empire_settings'][$c['callup']['setting'] ?? ''])) {
            $out[] = 'callup.setting is not an empire setting';
        }
        if (!in_array($c['callup']['unit'] ?? null, $units, true)) {
            $out[] = 'callup.unit is not a unit';
        }
        foreach ($c['callup']['types'] ?? [] as $type) {
            if (!in_array($type, $attacks, true)) {
                $out[] = "callup.types.$type is not an attack type";
            }
        }
        if (($c['callup']['per_million'] ?? 0) < 1 || ($c['callup']['keep'] ?? 0) > 1) {
            $out[] = 'callup needs per_million of 1 or more and a keep of 1 or less';
        }
        $d = $c['research']['discoveries'] ?? null;
        if (!is_array($d) || !is_array($d['list'] ?? null) || $d['list'] === [] || !is_float($d['chance'] ?? null)
            || $d['chance'] <= 0 || $d['chance'] >= 1) {
            $out[] = 'research.discoveries needs a chance above 0 and below 1, and a list of finds';
        } else {
            foreach ($d['list'] as $key => $find) {
                $weight = $find['weight'] ?? 0;
                if ((!is_int($weight) && !is_float($weight)) || $weight <= 0) {
                    $out[] = "research.discoveries.list.$key.weight must be a number above 0";
                }
                foreach ($find['units'] ?? [] as $u => $n) {
                    if (!in_array($u, $units, true) || !is_int($n) || $n < 1) {
                        $out[] = "research.discoveries.list.$key.units.$u must be a unit and a whole number above 0";
                    }
                }
                foreach ($find['resources'] ?? [] as $res => $n) {
                    if (!in_array($res, $resources, true) || !is_int($n) || $n < 1) {
                        $out[] = "research.discoveries.list.$key.resources.$res must be a resource and a whole number above 0";
                    }
                }
                if (($find['units'] ?? []) === [] && ($find['resources'] ?? []) === []) {
                    $out[] = "research.discoveries.list.$key gives nothing";
                }
            }
        }
        foreach ($c['superweapons'] ?? [] as $type => $w) {
            if (!in_array($type, $attacks, true) || ($c['attack_types'][$type]['battle'] ?? true) !== false) {
                $out[] = "superweapons.$type must be an attack type with no battle";
            }
            if (!is_float($w['dud'] ?? null) || $w['dud'] < 0 || $w['dud'] >= 1) {
                $out[] = "superweapons.$type.dud must be a number from 0 up to 1";
            }
            if (isset($w['land']) && (!in_array($w['land']['becomes'] ?? null, $lands, true) || !is_int($w['land']['max'] ?? null))) {
                $out[] = "superweapons.$type.land needs a land type to become and a whole number for the most";
            }
            foreach ($w['resources'] ?? [] as $res => $multiple) {
                if (!in_array($res, $resources, true) || !is_float($multiple)) {
                    $out[] = "superweapons.$type.resources.$res must be a resource and a multiple";
                }
            }
            foreach ($w['units'] ?? [] as $u => $multiple) {
                if (!in_array($u, $units, true) || !is_float($multiple)) {
                    $out[] = "superweapons.$type.units.$u must be a unit and a multiple";
                }
            }
        }
        foreach ($c['black_market']['offers'] ?? [] as $kind => $chance) {
            if (!isset($c['offers'][$kind]) || !is_float($chance) || $chance < 0 || $chance > 1) {
                $out[] = "black_market.offers.$kind must be an offer kind and a chance from 0 to 1";
            }
        }
        if (!in_array($c['black_market']['unit'] ?? null, $units, true)) {
            $out[] = 'black_market.unit is not a unit';
        }
        foreach ($c['ransom'] ?? [] as $op => $store) {
            if (($c['ops'][$op]['effect'] ?? null) !== 'steal' || !in_array($store, $resources, true)) {
                $out[] = "ransom.$op must be an op that steals, and a resource";
            }
        }
        return $out;
    }
}
