<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Baronies;

use RealmForge\Engine\EmpireState;
use RealmForge\Rulesets\ConfigRuleset;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;

/**
 * Ashen Baronies: the config ruleset plus region bonuses. Labs and fortified zones produce nothing themselves; their
 * worth is a modifier that grows with their share of the barony's land. The config's `region_bonuses` names, for each
 * land type, `modifiers` (modifier name => weight) and `max_share`:
 *
 *   modifier x (1 + weight x min(acres of the type / all acres, max_share))
 *
 * A weight under `production` applies to every production.<target> modifier. With labs at a weight of 1.0 up to a
 * fifth of the land, 10 acres of labs in 100 give +10% output; 30 in 100 give the cap, +20%.
 */
class BaronyRuleset extends ConfigRuleset
{
    public function __construct(array $config)
    {
        parent::__construct($config);
        $problems = self::checkBonuses($config);
        if ($problems !== []) {
            throw new InvalidRulesetException((string)$config['key'], $problems);
        }
    }

    public function modifier(EmpireState $state, string $name, ?string $action = null): float
    {
        $m = parent::modifier($state, $name, $action);
        $total = $state->totalLand();
        if ($total <= 0) {
            return $m;
        }
        $group = str_starts_with($name, 'production.') ? 'production' : $name;
        foreach ($this->config['region_bonuses'] ?? [] as $type => $bonus) {
            $weight = $bonus['modifiers'][$group] ?? null;
            if ($weight === null) {
                continue;
            }
            $share = min(($state->land[$type] ?? 0) / $total, (float)$bonus['max_share']);
            $m *= 1 + (float)$weight * $share;
        }
        return $m;
    }

    /** @return list<string> what is wrong with the `region_bonuses` section */
    public static function checkBonuses(array $config): array
    {
        $bonuses = $config['region_bonuses'] ?? [];
        if (!is_array($bonuses)) {
            return ['region_bonuses must be a list of land types'];
        }
        $known = array_merge(RulesetSchema::MODIFIERS, ['production']);
        $problems = [];
        foreach ($bonuses as $type => $bonus) {
            $p = "region_bonuses.$type";
            if (!isset($config['land']['types'][$type])) {
                $problems[] = "$p is not a known land type";
                continue;
            }
            $share = $bonus['max_share'] ?? null;
            if (!is_int($share) && !is_float($share) || $share <= 0 || $share > 1) {
                $problems[] = "$p.max_share must be a number above 0, at most 1";
            }
            if (!is_array($bonus['modifiers'] ?? null) || $bonus['modifiers'] === []) {
                $problems[] = "$p.modifiers must name at least one modifier";
                continue;
            }
            foreach ($bonus['modifiers'] as $name => $weight) {
                if (!in_array($name, $known, true)) {
                    $problems[] = "$p.modifiers.$name is not a known modifier";
                } elseif (!is_int($weight) && !is_float($weight) || $weight <= -1) {
                    $problems[] = "$p.modifiers.$name must be a number above -1";
                }
            }
        }
        return $problems;
    }
}
