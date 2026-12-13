<?php

declare(strict_types=1);

/**
 * Ruleset "frontier": Frontier.
 *
 * Its identity (key, name, tagline, family, version) is in ruleset.json; this file will hold
 * every game number once the ruleset is built (RealmForge's docs/TRADERS_PLAN.md). Until then it holds no game numbers,
 * and a server running it shows "being forged".
 */
return [
    // The Traders engine's turn model (TRADERS_PLAN.md, "Turns and time")
    'turn_model' => 'DailyTurns',
];
