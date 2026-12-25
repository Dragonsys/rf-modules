<?php

declare(strict_types=1);

/**
 * Ruleset "frontier": Frontier.
 *
 * Its identity (key, name, tagline, family, version) lives in ruleset.json. This file will hold every game number once
 * the ruleset is built (RealmForge's docs/TRADERS_PLAN.md); until then it holds none, and a server running it shows
 * "being forged".
 */
return [
    // The Traders engine's turn model (TRADERS_PLAN.md, "Turns and time")
    'turn_model' => 'DailyTurns',
];
