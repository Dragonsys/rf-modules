<?php

declare(strict_types=1);

/**
 * Ruleset "halvenreach": Houses of Halvenreach.
 *
 * Its identity (key, name, tagline, family, version) lives in ruleset.json. This file will hold every game number once
 * the ruleset is built (RealmForge's docs/SAGA_PLAN.md); until then it holds none, and a server running it shows
 * "being forged".
 */
return [
    // The Saga engine's turn model (SAGA_PLAN.md, "Turns and time")
    'turn_model' => 'DailyTurns',
];
