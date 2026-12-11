<?php

declare(strict_types=1);

/**
 * Ruleset "sovereign": Sovereign Stars. Its identity (key, name, tagline, family, version) is in ruleset.json; this file will hold
 * every game number once the ruleset is built (RealmForge's docs/RULESETS.md and docs/REALMFORGE_PLAN.md). Until then
 * it names only the turn model, and a server running it shows "being forged".
 */
return [
    // DailyTurns, ContinuousWithActions or WorldCalendar (RealmForge's docs/REALMFORGE_PLAN.md#turn-models)
    'turn_model' => 'ContinuousWithActions',
];
