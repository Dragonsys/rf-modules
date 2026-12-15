<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Baronies;

use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;

/**
 * Ashen Baronies: the config ruleset plus four rules of its own, each set in its own config section.
 *
 * - `region_bonuses`: a land type that lifts modifiers in proportion to its share of the barony:
 *     modifier x (1 + weight x min(acres of the type / all acres, max_share))
 *   A weight under `production` applies to every production.<target>, one under `troops` to production.<unit> for
 *   the military units only.
 * - `tech`: the barony's tech level is the amount it holds of one resource, up to `max_points`. Each named modifier is
 *     modifier x (1 + per_point x weight x points)
 *   A weight under `production` or `upkeep` applies to every modifier with that prefix; a negative weight lowers it.
 * - `support_output`: for a land type, its output at each step of the unrest ladder, from best to worst.
 * - `tax_drag`: each point of tithe above `above` cuts growth by `growth_per_point` of its rate (never below none).
 *
 * One battle rule needs no section: a barony left with no troops that can defend (every unit with a defence of 0, or
 * none at all) that loses a battle is overrun. Every region goes to the attacker, what is left of its military
 * (agents aside) is lost, and with no land left it falls (`defeat.when`).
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
            $points = min($state->resource($t['resource']), (int)$t['max_points']);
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
     * produce, the upkeep of every resource something costs in upkeep, and income, attack, defence and growth.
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
        return array_values(array_unique($names));
    }

    /** The tech level shown to the player: the points held, up to the cap. */
    public function techLevel(EmpireState $state): int
    {
        $t = $this->config['tech'] ?? null;
        return $t === null ? 0 : min($state->resource($t['resource']), (int)$t['max_points']);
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

    /** The engine's production step, with each land type's output scaled by its support factor. */
    protected function produce(EmpireState $s, TickContext $c, TickReport $r): EmpireState
    {
        $gain = [];
        foreach ($s->land as $k => $n) {
            $f = $this->supportFactor($s, $k);
            foreach ($this->landTypes()[$k]['produces'] ?? [] as $target => $amount) {
                $gain[$target] = ($gain[$target] ?? 0) + $n * $amount * $f;
            }
        }
        foreach ([[$this->buildings(), $s->buildings], [$this->jobs(), $s->workers]] as [$defs, $owned]) {
            foreach ($owned as $k => $n) {
                foreach ($defs[$k]['produces'] ?? [] as $target => $amount) {
                    $gain[$target] = ($gain[$target] ?? 0) + $n * $amount;
                }
            }
        }
        $resources = $s->resources;
        $units = $s->units;
        foreach ($gain as $target => $amount) {
            $made = (int)round($amount * $c->scale * $this->modifier($s, "production.$target", $c->action));
            if ($made <= 0) {
                continue;
            }
            if (isset($this->resources()[$target])) {
                $resources[$target] = ($resources[$target] ?? 0) + $made;
            } else {
                $units[$target] = ($units[$target] ?? 0) + $made;
            }
            $r->add('produced', ['target' => $target, 'amount' => $made]);
        }
        return $s->with(['resources' => $resources, 'units' => $units]);
    }

    /** @return list<string> what is wrong with the barony's own sections */
    /** A lost battle with no defending troops overruns the barony: all its land goes, and its remaining military. */
    public function battleOutcome(string $type, array $battle, float $share, EmpireState $attacker, EmpireState $defender): array
    {
        if (!$battle['won'] || $this->hasArmy($defender)) {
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

    public static function check(array $config): array
    {
        $problems = [];
        $land = $config['land']['types'] ?? [];
        $known = array_merge(RulesetSchema::MODIFIERS, ['production', 'troops', 'upkeep']);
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
        return $problems;
    }
}
