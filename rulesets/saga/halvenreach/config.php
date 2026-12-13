<?php

declare(strict_types=1);

/**
 * Ruleset "halvenreach": Houses of Halvenreach.
 *
 * Its identity (key, name, tagline, family, version) is in ruleset.json; this file will hold
 * every game number once the ruleset is built (RealmForge's docs/SAGA_PLAN.md). Until then it holds no game numbers,
 * and a server running it shows "being forged".
 */
return [
    // The Saga engine's turn model (SAGA_PLAN.md, "Turns and time")
    'turn_model' => 'DailyTurns',
];
