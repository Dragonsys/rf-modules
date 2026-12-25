<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Baronies;

use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;

/**
 * Ashen Baronies: the config ruleset plus rules of its own, each set in its own config section.
 *
 * - `region_bonuses`: a land type that lifts modifiers in proportion to its share of the barony:
 *     modifier x (1 + weight x min(acres of the type / all acres, max_share))
 *   A weight under `production` applies to every production.<target>, one under `troops` to production.<unit> for
 *   the military units only.
 * - `tech`: the barony's tech level is the amount it holds of one resource, counted per land and capped at
 *   `max_points`: with `land_basis` set, the level is points x land_basis / regions, so a barony of that many regions
 *   has a level equal to its points, a larger one less and a smaller one more (without it, the raw total). Each named
 *   modifier is
 *     modifier x (1 + per_point x weight x level)
 *   A weight under `production`, `upkeep` or `decay` applies to every modifier with that prefix; a negative weight
 *   lowers it (a negative `decay` weight is tech cutting what a store loses to spoilage).
 * - `win_points`: a battle won for one of the listed attack types earns the attacker that many points of `resource`
 *   (which the score counts), or with `per_regions` that many for every `per_regions` regions the target held, cut like the land taken when the hit is a repeat on the same target (the `share` the
 *   engine passes already carries that cut) and shared like any gain in a group attack. Win points cannot be sent as
 *   aid: they are earned in battle.
 * - `support_output`: for a land type, its output at each step of the unrest ladder, from best to worst.
 * - `tax_drag`: each point of tithe above `above` cuts growth by `growth_per_point` of its rate (never below none).
 * - `weather_output`: for a land type, the weight of the round's weather (the `+weather` bonus, given by the `events`
 *   section) on its output: output x (1 + weight x bonus), never below none. Support and weather reach the engine
 *   through `landOutput()`, so its own `mix` settings (foundries, river valleys) apply on top.
 * - `army_morale`: the troops fight at `floor` of their strength with the `meter` (morale) empty and at full strength
 *   with it full, in between by the meter's share of its range.
 * - `army_scaling`: for an attack type, its attack power each round is multiplied by 1 + `per_region` x the target's
 *   troops per region, at most `max` (a guerrilla band hits harder the bigger the army it slips past).
 * - `missiles`: for an attack type with no battle, what a hit does (see missileOutcome()), each number a multiple of
 *   the attack type's `share`: `land` (`share`, and the land type it `becomes`), `people`, `resources` (resource =>
 *   multiple) and `effects` (timed, on the `attacker` or the `defender`).
 * - `interception`: a target's `unit` can shoot a missile down: `rate` x that unit per region, up to `max`.
 *
 * One battle rule needs no section: a barony left with no troops that can defend (every unit with a defence of 0, or
 * none at all) that loses a battle for its land is overrun. Every region goes to the attacker, what is left of its
 * military (agents aside) is lost, and with no land left it falls (`defeat.when`).
 *
 * Another reads `combat.min_score_ratio`: a battle won against a barony whose score is below that share of the
 * attacker's takes nothing and earns no win points. Every attack here needs a war, and the engine lifts the score range
 * for barons at war, so without this the range would never hold and a big baron could strip a small one to nothing.
 */
class BaronyRuleset extends ConfigRuleset
{
    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = self::check($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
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
     * The engine's sources (race, buildings, settings) and the barony's own rules: each ore-ridge-like region, the
     * tech level and the tithe drag, with the factor each puts on every modifier it touches now.
     */
    public function modifierSources(EmpireState $state): array
    {
        $out = parent::modifierSources($state);
        $rules = [];
        foreach ($this->ruleNames() as $name) {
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
     * What each of the barony's own rules multiplies a modifier by now, keyed by rule (region:<type>, tech, tax).
     * modifier() applies all of them; modifierSources() lists them.
     * @return array<string,float>
     */
    private function ruleFactors(EmpireState $state, string $name): array
    {
        $groups = [$name];
        if (str_starts_with($name, 'production.')) {
            $groups[] = 'production';
            $unit = substr($name, 11);
            if (($this->units()[$unit]['role'] ?? 'military') === 'military' && isset($this->units()[$unit])) {
                $groups[] = 'troops';
            }
        } elseif (str_starts_with($name, 'upkeep.')) {
            $groups[] = 'upkeep';
        } elseif (str_starts_with($name, 'decay.')) {
            $groups[] = 'decay';
        }

        $out = [];
        $total = $state->totalLand();
        if ($total > 0) {
            foreach ($this->config['region_bonuses'] ?? [] as $type => $bonus) {
                $share = min(($state->land[$type] ?? 0) / $total, (float)$bonus['max_share']);
                foreach ($groups as $g) {
                    if (isset($bonus['modifiers'][$g])) {
                        $out["region:$type"] = ($out["region:$type"] ?? 1.0)
                            * (1 + (float)$bonus['modifiers'][$g] * $share);
                    }
                }
            }
        }

        if (isset($this->config['tech'])) {
            $t = $this->config['tech'];
            $points = $this->techPoints($state);
            foreach ($groups as $g) {
                if (isset($t['modifiers'][$g])) {
                    $out['tech'] = ($out['tech'] ?? 1.0)
                        * max(0.0, 1 + (float)$t['per_point'] * (float)$t['modifiers'][$g] * $points);
                }
            }
        }

        if ($name === 'growth' && isset($this->config['tax_drag'])) {
            $d = $this->config['tax_drag'];
            $over = max(0, $state->taxRate - (int)$d['above']);
            $out['tax'] = max(0.0, 1 - (float)$d['growth_per_point'] * $over);
        }
        return $out;
    }

    /**
     * Every modifier name the barony's own rules can touch: the production of whatever its regions and buildings
     * produce, the upkeep of every resource something costs in upkeep, the spoilage of every resource that decays, and
     * income, attack, defence and growth.
     * @return list<string>
     */
    private function ruleNames(): array
    {
        $names = ['income', 'attack', 'defence', 'growth'];
        foreach ([...array_values($this->landTypes()), ...array_values($this->buildings())] as $def) {
            foreach (array_keys($def['produces'] ?? []) as $target) {
                $names[] = "production.$target";
            }
        }
        $defs = [...array_values($this->landTypes()), ...array_values($this->buildings()),
            ...array_values($this->units())];
        foreach ($defs as $def) {
            foreach (array_keys($def['upkeep'] ?? []) as $resource) {
                $names[] = "upkeep.$resource";
            }
        }
        foreach ($this->resources() as $resource => $def) {
            if (($def['decay'] ?? 0) > 0) {
                $names[] = "decay.$resource";
            }
        }
        return array_values(array_unique($names));
    }

    /** The tech level shown to the player: the points held, per `land_basis` regions of land, up to the cap, rounded down. */
    public function techLevel(EmpireState $state): int
    {
        return (int)floor($this->techPoints($state));
    }

    /**
     * The tech level the modifiers use: the tech held, scaled to the barony's land when `land_basis` is set (a barony
     * twice the basis counts half its points, one half the basis twice), up to `max_points`.
     */
    private function techPoints(EmpireState $state): float
    {
        $t = $this->config['tech'] ?? null;
        if ($t === null) {
            return 0.0;
        }
        $held = (float)$state->resource($t['resource']);
        if (isset($t['land_basis'])) {
            $held = $held * (int)$t['land_basis'] / max(1, $state->totalLand());
        }
        return min($held, (float)$t['max_points']);
    }

    /** What one acre of a land type yields at the barony's support level (1.0 unless support_output names it). */
    public function supportFactor(EmpireState $state, string $landType): float
    {
        $steps = $this->config['support_output'][$landType] ?? null;
        if ($steps === null) {
            return 1.0;
        }
        $i = array_search($state->unrest, $this->unrestLevels(), true);
        return (float)$steps[$i === false ? 0 : $i];
    }

    /**
     * What one acre of a land type makes this tick: its `produces`, scaled by the barony's support (support_output)
     * and, for the land types in `weather_output`, by the weather (the `+weather` bonus). The engine splits the result
     * by the type's `mix` setting and multiplies it by the acres and the production modifiers.
     */
    public function landOutput(EmpireState $state, string $landType, array $produces, TickContext $context): array
    {
        $f = $this->supportFactor($state, $landType);
        $weight = $this->config['weather_output'][$landType] ?? null;
        if ($weight !== null) {
            $f *= max(0.0, 1 + (float)$weight * $this->bonus($state, '+weather', $context->action));
        }
        if (abs($f - 1.0) < 1e-12) {
            return $produces;
        }
        return array_map(static fn (int|float $amount): int|float => $amount * $f, $produces);
    }

    /** The troops' strength in battle: `army_morale`'s floor with the morale meter empty, 1 with it full. */
    public function battleMorale(EmpireState $state): float
    {
        $m = $this->config['army_morale'] ?? null;
        if ($m === null) {
            return parent::battleMorale($state);
        }
        $meter = $this->meters()[$m['meter']];
        $value = $state->meters[$m['meter']] ?? $meter['start'];
        $floor = (float)$m['floor'];
        return $floor + (1 - $floor) * max(0.0, min(1.0, ($value - $meter['min']) / ($meter['max'] - $meter['min'])));
    }

    /** A band named in `army_scaling` hits harder against a big army: x (1 + per_region x troops per region), up to max. */
    public function attackPower(string $type, float $power, EmpireState $attacker, EmpireState $defender): float
    {
        $s = $this->config['army_scaling'][$type] ?? null;
        if ($s === null) {
            return $power;
        }
        $perRegion = $this->troops($defender) / max(1, $defender->totalLand());
        return $power * min((float)$s['max'], 1 + (float)$s['per_region'] * $perRegion);
    }

    /** Troops: military units that can attack or defend (agents and missiles are not). */
    public function troops(EmpireState $state): int
    {
        $n = 0;
        foreach ($this->units() as $key => $unit) {
            if (($unit['role'] ?? 'military') === 'military' && (($unit['attack'] ?? 0) > 0 || ($unit['defence'] ?? 0) > 0)) {
                $n += $state->units[$key] ?? 0;
            }
        }
        return $n;
    }

    /** The chance (0 to 1) that the target's `interception` unit shoots a missile down. */
    public function interceptChance(EmpireState $defender): float
    {
        $i = $this->config['interception'] ?? null;
        if ($i === null) {
            return 0.0;
        }
        return min((float)$i['max'], (float)$i['rate'] * ($defender->units[$i['unit']] ?? 0) / max(1, $defender->totalLand()));
    }

    /**
     * What an attack does. A missile (an attack type in `missiles`) does its listed damage; any other that wins a
     * battle for land against a barony with no troops that can defend overruns it: all its land goes, and its
     * remaining military. A battle won for an attack type in `win_points` also earns the attacker its win points.
     */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        $missile = $this->config['missiles'][$type] ?? null;
        if ($missile !== null) {
            return $this->missileOutcome($missile, $battle, $share, $attacker, $defender);
        }
        if ($this->beneath($attacker, $defender)) {
            $share = 0.0;
        }
        return $this->withWinPoints($type, $battle, $share, $defender, $this->conquest($type, $battle, $share, $attacker, $defender));
    }

    /**
     * Whether the defender's score is below `combat.min_score_ratio` of the attacker's: a battle won for its land then takes
     * nothing (battleOutcome()). The attacker's score counts the troops it has at home, not those it sent.
     */
    public function beneath(EmpireState $attacker, EmpireState $defender): bool
    {
        $ratio = (float)($this->combat()['min_score_ratio'] ?? 0);
        return $ratio > 0 && $this->score($defender) < $ratio * $this->score($attacker);
    }

    /** The land (or stores) a battle takes, or all of it from a barony with no army left to hold it. */
    private function conquest(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        $takesLand = ($this->attackTypes()[$type]['takes'] ?? null) === 'land';
        if (!$takesLand || !$battle['won'] || $share <= 0 || $this->hasArmy($defender)) {
            return parent::battleOutcome($type, $battle, $share, $attacker, $defender);
        }
        $out = parent::battleOutcome($type, $battle, 1.0, $attacker, $defender);
        $units = $out['defender']->units;
        foreach ($this->units() as $key => $unit) {
            if (($unit['role'] ?? null) !== 'agent' && ($units[$key] ?? 0) > 0) {
                $out['destroyed'][$key] = $units[$key];
                unset($units[$key]);
            }
        }
        $out['defender'] = $out['defender']->with(['units' => $units]);
        return $out;
    }

    /**
     * What a won battle earns in win points: the attack type's points in `win_points`, cut by the same share as the land
     * (`$share` is already the type's `share` after the cut for repeats on the same target, so a repeat hit earns
     * proportionally less). With `per_regions` set, the points are for every that many regions the target held before
     * the battle, so beating a big barony is worth more than beating a small one. They are not listed among the gains, which the battle report counts as taken.
     * @param array<string,mixed> $out the outcome so far
     * @return array<string,mixed>
     */
    private function withWinPoints(string $type, array $battle, float $share, EmpireState $defender, array $out): array
    {
        $w = $this->config['win_points'] ?? null;
        $full = (float)($this->attackTypes()[$type]['share'] ?? 0);
        if ($w === null || !$battle['won'] || !isset($w['types'][$type]) || $full <= 0) {
            return $out;
        }
        $points = (int)$w['types'][$type] * min(1.0, $share / $full);
        if (isset($w['per_regions'])) {
            $points *= $defender->totalLand() / (int)$w['per_regions'];
        }
        $points = (int)round($points);
        if ($points < 1) {
            return $out;
        }
        $resources = $out['attacker']->resources;
        $resources[$w['resource']] = ($resources[$w['resource']] ?? 0) + $points;
        $out['attacker'] = $out['attacker']->with(['resources' => $resources]);
        return $out;
    }

    /** Win points are earned in battle: they never arrive as aid (or in a deal), whatever the sender gave. */
    public function onTransfer(array $goods, EmpireState $from, EmpireState $to, string $kind): array
    {
        $out = parent::onTransfer($goods, $from, $to, $kind);
        $key = $this->config['win_points']['resource'] ?? null;
        if ($key !== null) {
            unset($out['goods'][$key]);
        }
        return $out;
    }

    /**
     * A missile's hit. Its timed effects always apply (the launch is seen); unless the target shoots it down (the
     * battle's dice roll, from 0 to 1, below interceptChance()), each damage in the `missiles` entry is its number x
     * the attack type's `share` of what the target holds: `land` turns that share of each kind of its regions (waste
     * excepted) into the land type it `becomes`, `people` kill that share of the people, `resources` spoil that share
     * of each. What is lost is listed as destroyed, by land type, `population` or resource.
     * @param array<string,mixed> $missile
     * @param array<string,mixed> $battle
     * @return array<string,mixed>
     */
    private function missileOutcome(array $missile, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        $out = ['attacker' => $attacker, 'defender' => $defender, 'gains' => [], 'destroyed' => [],
            'effects' => array_values($missile['effects'] ?? [])];
        if (($battle['roll'] ?? 1.0) < $this->interceptChance($defender)) {
            return $out;
        }
        $changes = [];
        if (isset($missile['land'])) {
            $into = (string)$missile['land']['becomes'];
            $land = $defender->land;
            $laid = 0;
            foreach ($land as $key => $acres) {
                $lost = $key === $into ? 0 : (int)floor($acres * min(1.0, $share * (float)$missile['land']['share']) + 1e-9);
                if ($lost > 0) {
                    $land[$key] = $acres - $lost;
                    $out['destroyed'][$key] = $lost;
                    $laid += $lost;
                }
            }
            $land[$into] = ($land[$into] ?? 0) + $laid;
            $changes['land'] = $land;
        }
        if (isset($missile['people'])) {
            $dead = (int)floor($defender->population * min(1.0, $share * (float)$missile['people']) + 1e-9);
            if ($dead > 0) {
                $changes['population'] = $defender->population - $dead;
                $out['destroyed']['population'] = $dead;
            }
        }
        if (isset($missile['resources'])) {
            $resources = $defender->resources;
            foreach ($missile['resources'] as $key => $multiple) {
                $lost = (int)floor(($resources[$key] ?? 0) * min(1.0, $share * (float)$multiple) + 1e-9);
                if ($lost > 0) {
                    $resources[$key] -= $lost;
                    $out['destroyed'][$key] = $lost;
                }
            }
            $changes['resources'] = $resources;
        }
        $out['defender'] = $defender->with($changes);
        return $out;
    }

    /** Whether the barony has any troops that can defend it. */
    public function hasArmy(EmpireState $state): bool
    {
        foreach ($this->units() as $key => $unit) {
            if (($unit['defence'] ?? 0) > 0 && ($state->units[$key] ?? 0) > 0) {
                return true;
            }
        }
        return false;
    }

    /** @return list<string> what is wrong with the barony's own sections */
    public static function check(array $config): array
    {
        $problems = [];
        $land = $config['land']['types'] ?? [];
        $known = array_merge(RulesetSchema::MODIFIERS, ['production', 'troops', 'upkeep', 'decay']);
        $num = static fn (mixed $v): bool => is_int($v) || is_float($v);

        $bonuses = $config['region_bonuses'] ?? [];
        if (!is_array($bonuses)) {
            $problems[] = 'region_bonuses must be a list of land types';
            $bonuses = [];
        }
        foreach ($bonuses as $type => $bonus) {
            $p = "region_bonuses.$type";
            if (!isset($land[$type])) {
                $problems[] = "$p is not a known land type";
                continue;
            }
            $share = $bonus['max_share'] ?? null;
            if (!$num($share) || $share <= 0 || $share > 1) {
                $problems[] = "$p.max_share must be a number above 0, at most 1";
            }
            if (!is_array($bonus['modifiers'] ?? null) || $bonus['modifiers'] === []) {
                $problems[] = "$p.modifiers must name at least one modifier";
                continue;
            }
            foreach ($bonus['modifiers'] as $name => $weight) {
                if (!in_array($name, $known, true)) {
                    $problems[] = "$p.modifiers.$name is not a known modifier";
                } elseif (!$num($weight) || $weight <= -1) {
                    $problems[] = "$p.modifiers.$name must be a number above -1";
                }
            }
        }

        if (array_key_exists('tech', $config)) {
            $t = $config['tech'];
            if (!is_array($t)) {
                $problems[] = 'tech must be a section';
            } else {
                if (!isset($config['resources'][$t['resource'] ?? null])) {
                    $problems[] = 'tech.resource is not a known resource';
                }
                if (!$num($t['per_point'] ?? null) || $t['per_point'] <= 0) {
                    $problems[] = 'tech.per_point must be a number above 0';
                }
                if (!is_int($t['max_points'] ?? null) || $t['max_points'] < 1) {
                    $problems[] = 'tech.max_points must be a whole number of 1 or more';
                }
                if (array_key_exists('land_basis', $t) && (!is_int($t['land_basis']) || $t['land_basis'] < 1)) {
                    $problems[] = 'tech.land_basis must be a whole number of regions, 1 or more';
                }
                foreach (is_array($t['modifiers'] ?? null) ? $t['modifiers'] : [] as $name => $weight) {
                    if (!in_array($name, $known, true)) {
                        $problems[] = "tech.modifiers.$name is not a known modifier";
                    } elseif (!$num($weight)) {
                        $problems[] = "tech.modifiers.$name must be a number";
                    }
                }
                if (!is_array($t['modifiers'] ?? null) || $t['modifiers'] === []) {
                    $problems[] = 'tech.modifiers must name at least one modifier';
                }
            }
        }

        $levels = count($config['unrest']['levels'] ?? ['loyal', 'uneasy', 'restless', 'rebellious']);
        foreach ($config['support_output'] ?? [] as $type => $steps) {
            if (!isset($land[$type])) {
                $problems[] = "support_output.$type is not a known land type";
            } elseif (!is_array($steps) || count($steps) !== $levels
                || array_filter($steps, static fn ($v) => !$num($v) || $v < 0) !== []) {
                $problems[] = "support_output.$type must give $levels numbers of 0 or more, one per unrest level";
            }
        }

        if (array_key_exists('tax_drag', $config)) {
            $d = $config['tax_drag'];
            if (!is_int($d['above'] ?? null) || $d['above'] < 0) {
                $problems[] = 'tax_drag.above must be a whole number of 0 or more';
            }
            if (!$num($d['growth_per_point'] ?? null) || $d['growth_per_point'] < 0) {
                $problems[] = 'tax_drag.growth_per_point must be a number of 0 or more';
            }
        }
        return [...$problems, ...self::checkWeather($config), ...self::checkWar($config),
            ...self::checkWinPoints($config)];
    }

    /** @return list<string> what is wrong with `win_points` */
    private static function checkWinPoints(array $config): array
    {
        if (!array_key_exists('win_points', $config)) {
            return [];
        }
        $w = $config['win_points'];
        if (!is_array($w)) {
            return ['win_points must be a section'];
        }
        $problems = [];
        $resource = $w['resource'] ?? null;
        if (!is_string($resource) || !isset($config['resources'][$resource])) {
            $problems[] = 'win_points.resource is not a known resource';
        } elseif (!isset($config['score']['resources'][$resource]) || $config['score']['resources'][$resource] <= 0) {
            $problems[] = 'win_points.resource must have a weight above 0 under score.resources';
        }
        if (!is_array($w['types'] ?? null) || $w['types'] === []) {
            return [...$problems, 'win_points.types must name at least one attack type'];
        }
        foreach ($w['types'] as $type => $points) {
            $attack = $config['attack_types'][$type] ?? null;
            if ($attack === null || ($attack['takes'] ?? null) !== 'land' || ($attack['battle'] ?? true) === false) {
                $problems[] = "win_points.types.$type must be an attack type that fights for land";
            } elseif (!is_int($points) || $points < 1) {
                $problems[] = "win_points.types.$type must be a whole number of points, 1 or more";
            }
        }
        if (array_key_exists('per_regions', $w) && (!is_int($w['per_regions']) || $w['per_regions'] < 1)) {
            $problems[] = 'win_points.per_regions must be a whole number of regions, 1 or more';
        }
        return $problems;
    }

    /** @return list<string> what is wrong with `weather_output` and `army_morale` */
    private static function checkWeather(array $config): array
    {
        $problems = [];
        $num = static fn (mixed $v): bool => is_int($v) || is_float($v);
        foreach ($config['weather_output'] ?? [] as $type => $weight) {
            if (!isset($config['land']['types'][$type])) {
                $problems[] = "weather_output.$type is not a known land type";
            } elseif (!$num($weight) || $weight < 0) {
                $problems[] = "weather_output.$type must be a number of 0 or more";
            }
        }
        if (array_key_exists('army_morale', $config)) {
            $m = $config['army_morale'];
            if (!is_array($m) || !isset($config['meters'][$m['meter'] ?? null])) {
                $problems[] = 'army_morale.meter must name a meter';
            }
            if (!is_array($m) || !$num($m['floor'] ?? null) || $m['floor'] <= 0 || $m['floor'] > 1) {
                $problems[] = 'army_morale.floor must be a number above 0, at most 1';
            }
        }
        return $problems;
    }

    /** @return list<string> what is wrong with `army_scaling`, `missiles` and `interception` */
    private static function checkWar(array $config): array
    {
        $problems = [];
        $num = static fn (mixed $v): bool => is_int($v) || is_float($v);
        $attacks = $config['attack_types'] ?? [];
        foreach ($config['army_scaling'] ?? [] as $type => $s) {
            $p = "army_scaling.$type";
            if (!isset($attacks[$type])) {
                $problems[] = "$p is not a known attack type";
            }
            if (!$num($s['per_region'] ?? null) || $s['per_region'] <= 0) {
                $problems[] = "$p.per_region must be a number above 0";
            }
            if (!$num($s['max'] ?? null) || $s['max'] < 1) {
                $problems[] = "$p.max must be a number of 1 or more";
            }
        }
        foreach ($config['missiles'] ?? [] as $type => $m) {
            $p = "missiles.$type";
            if (!isset($attacks[$type]) || ($attacks[$type]['battle'] ?? true) !== false) {
                $problems[] = "$p must be an attack type with no battle";
                continue;
            }
            $damage = array_intersect(['land', 'people', 'resources'], array_keys((array)$m));
            if ($damage === [] && ($m['effects'] ?? []) === []) {
                $problems[] = "$p must do something: land, people, resources or effects";
            }
            foreach (array_diff(array_keys((array)$m), ['land', 'people', 'resources', 'effects']) as $k) {
                $problems[] = "$p.$k is not a known setting";
            }
            if (isset($m['land'])) {
                if (!$num($m['land']['share'] ?? null) || $m['land']['share'] <= 0) {
                    $problems[] = "$p.land.share must be a number above 0";
                }
                if (!isset($config['land']['types'][$m['land']['becomes'] ?? null])) {
                    $problems[] = "$p.land.becomes must be a land type";
                }
            }
            if (isset($m['people']) && (!$num($m['people']) || $m['people'] <= 0)) {
                $problems[] = "$p.people must be a number above 0";
            }
            foreach (isset($m['resources']) ? (array)$m['resources'] : [] as $key => $multiple) {
                if (!isset($config['resources'][$key])) {
                    $problems[] = "$p.resources.$key is not a known resource";
                } elseif (!$num($multiple) || $multiple <= 0) {
                    $problems[] = "$p.resources.$key must be a number above 0";
                }
            }
            foreach (isset($m['effects']) ? (array)$m['effects'] : [] as $i => $fx) {
                $q = "$p.effects.$i";
                $name = (string)($fx['modifier'] ?? '');
                $prefixed = in_array(explode('.', $name, 2)[0], RulesetSchema::MODIFIER_PREFIXES, true);
                if (!in_array($fx['side'] ?? null, ['attacker', 'defender'], true)) {
                    $problems[] = "$q.side must be attacker or defender";
                }
                if (!in_array($name, RulesetSchema::MODIFIERS, true) && !$prefixed
                    && preg_match(RulesetSchema::BONUS, $name) !== 1) {
                    $problems[] = "$q.modifier is not a known modifier";
                }
                if (!$num($fx['value'] ?? null) || $fx['value'] <= 0) {
                    $problems[] = "$q.value must be a multiplier above 0";
                }
                if (!is_int($fx['minutes'] ?? null) || $fx['minutes'] < 1) {
                    $problems[] = "$q.minutes must be a whole number of 1 or more";
                }
            }
        }
        if (array_key_exists('interception', $config)) {
            $i = $config['interception'];
            if (!is_array($i) || !isset($config['units'][$i['unit'] ?? null])) {
                $problems[] = 'interception.unit must be a unit';
            }
            if (!is_array($i) || !$num($i['rate'] ?? null) || $i['rate'] <= 0) {
                $problems[] = 'interception.rate must be a number above 0';
            }
            if (!is_array($i) || !$num($i['max'] ?? null) || $i['max'] <= 0 || $i['max'] > 1) {
                $problems[] = 'interception.max must be a number above 0, at most 1';
            }
        }
        return $problems;
    }
}
