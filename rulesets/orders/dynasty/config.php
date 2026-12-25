<?php

declare(strict_types=1);

/**
 * Ruleset "dynasty": Once A Day Dynasty.
 *
 * Its identity (key, name, tagline, family, version) lives in ruleset.json. This file will hold every game number once
 * the ruleset is built (RealmForge's docs/ORDERS_PLAN.md, and the first design on rf-modules issue #182). Until then it
 * holds none, and a server running it shows "being forged". Even the turn schedule waits: in the Orders family `turns`
 * is part of the game, so a file with only that section would read as a half-written game instead of one being forged.
 * The plan is one turn a day, settled at 20:00 UTC.
 */
return [];
