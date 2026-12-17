<?php

declare(strict_types=1);

/**
 * Ruleset "baronies": Ashen Baronies. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (tech level, ridges, coasts, tax drag, overrun) are in
 * src/BaronyRuleset.php.
 *
 * A turn stands for one year of the barony. The rules and their ratios follow the 1990s door game this remakes, as
 * recorded by playing it; every name and line of text is new. People are counted in tens of thousands.
 */
return [
    'turn_model' => 'DailyTurns',
    // 8 turns a day with no banking: a turn not taken that day is lost. Protection for the first 20.
    'pace' => [
        'turns_per_day' => 8,
        'max_turns' => 8,
        'start_turns' => 8,
        'protection_turns' => 20,
    ],

    // Gold pays for everything; 5% of the rations spoil each year. Tech points raise the barony's tech level
    // (src/BaronyRuleset.php).
    'resources' => [
        'gold' => ['start' => 2000, 'role' => 'money'],
        'food' => ['start' => 1000, 'role' => 'food', 'decay' => 0.05],
        'tech' => ['start' => 0],
    ],

    // 10,000 people at the start (each counts for ten thousand); a 15% tithe from them brings in about 5,200 gold
    'population' => [
        'start' => 10000,
        'growth' => 0.04,            // 4% a year toward the shelter the regions give
        'overcrowd_loss' => 0.2,
        'food_per_person' => 0.015,
        'tax_per_person' => 3.455,   // gold per person a year at a 100% tithe
        'tax_rate' => ['min' => 0, 'default' => 15, 'max' => 50],
        'starvation_loss' => 0.1,
        'base_housing' => 0,
    ],

    // Regions are the economy. Every region costs 913 gold a year to hold and shelters 1,000 people (cities 3,000).
    // A new barony holds 15: 2 farmland, 5 sun flats, 5 ore ridges and 3 salt coasts.
    'land' => [
        'types' => [
            'coast' => ['start' => 3, 'housing' => 1000, 'produces' => ['gold' => 4330], 'upkeep' => ['gold' => 913]],
            'ridge' => ['start' => 5, 'housing' => 1000, 'produces' => ['gold' => 3750], 'upkeep' => ['gold' => 913]],
            'desert' => ['start' => 5, 'housing' => 1000, 'produces' => ['gold' => 4390], 'upkeep' => ['gold' => 913]],
            'farm' => ['start' => 2, 'housing' => 1000, 'produces' => ['food' => 301], 'upkeep' => ['gold' => 913]],
            'river' => ['start' => 0, 'housing' => 1000, 'produces' => ['gold' => 2500, 'food' => 150],
                'upkeep' => ['gold' => 913]],
            // a foundry splits its output: 15% to each kind of troop, the rest to gold
            'foundry' => ['start' => 0, 'housing' => 1000, 'produces' => ['gold' => 250, 'infantry' => 4.74,
                'jet' => 3.4, 'turret' => 3.13, 'tank' => 0.93], 'upkeep' => ['gold' => 913]],
            'city' => ['start' => 0, 'housing' => 3000, 'upkeep' => ['gold' => 913]],
            'lab' => ['start' => 0, 'housing' => 1000, 'produces' => ['tech' => 1], 'upkeep' => ['gold' => 913]],
        ],
        // The wasteland market starts empty and gains 1,000 regions a day. A region costs 917 gold plus 33 for each
        // one the buyer holds (1,412 at 15); up to 500 a turn; a protected newcomer may always buy 300 in all.
        'market' => [
            'stock' => 0,
            'max_stock' => 5000,
            'refill_per_day' => 1000,
            'price' => 917,
            'price_per_acre' => 33,
            'max_per_turn' => 500,
            'starter_acres' => 300,
        ],
    ],

    // Rules of the barony's own (src/BaronyRuleset.php):
    // - ore ridges speed the foundries: +1% troops for each 1% of the land they cover, up to +25%;
    // - the tech level: each point raises output, tithes, attack and defence by 0.05% and cuts upkeep by 0.025%,
    //   up to 1,000 points (+50% and -25%);
    // - salt coasts live on visitors, so their gold falls with support: 100%, 70%, 40%, 10% down the ladder;
    // - a tithe above 15% slows growth by 4% of its rate for each point (none at all from 40%).
    'region_bonuses' => [
        'ridge' => ['modifiers' => ['troops' => 1.0], 'max_share' => 0.25],
    ],
    'tech' => [
        'resource' => 'tech',
        'per_point' => 0.0005,
        'max_points' => 1000,
        'modifiers' => ['production' => 1.0, 'income' => 1.0, 'attack' => 1.0, 'defence' => 1.0, 'upkeep' => -0.5],
    ],
    'support_output' => ['coast' => [1.0, 0.7, 0.4, 0.1]],
    'tax_drag' => ['above' => 15, 'growth_per_point' => 0.04],

    // Troops sell back for a third of their price. Infantry are cheap and eat the most; jets only attack, turrets only
    // defend, tanks do both and cost little to keep.
    'units' => [
        'infantry' => ['cost' => ['gold' => 280], 'upkeep' => ['gold' => 0.4], 'food' => 0.01, 'attack' => 1,
            'defence' => 1, 'sell' => 0.333, 'start' => 100],
        'jet' => ['cost' => ['gold' => 343], 'upkeep' => ['gold' => 1], 'food' => 0.002, 'attack' => 2,
            'defence' => 0, 'sell' => 0.333],
        'turret' => ['cost' => ['gold' => 376], 'upkeep' => ['gold' => 0.5], 'food' => 0.002, 'attack' => 0,
            'defence' => 2, 'sell' => 0.333],
        'tank' => ['cost' => ['gold' => 2231], 'upkeep' => ['gold' => 0.8], 'food' => 0.002, 'attack' => 4,
            'defence' => 4, 'sell' => 0.333],
        'spy' => ['cost' => ['gold' => 706], 'upkeep' => ['gold' => 0.5], 'food' => 0.002, 'attack' => 0,
            'defence' => 0, 'sell' => 0.14, 'role' => 'agent'],
    ],

    // A year's focus: the foundries turn to one kind of troop and make three times as many of it.
    'actions' => [
        'arm_infantry' => ['turns' => 1, 'boost' => ['production.infantry' => 3]],
        'arm_jets' => ['turns' => 1, 'boost' => ['production.jet' => 3]],
        'arm_turrets' => ['turns' => 1, 'boost' => ['production.turret' => 3]],
        'arm_tanks' => ['turns' => 1, 'boost' => ['production.tank' => 3]],
    ],

    // Three ways to attack, none costing a turn: an assault takes a fifth of the regions; a strike hits harder for
    // half the land; a siege fights weaker for more.
    'attack_types' => [
        'assault' => ['attackers' => ['infantry', 'jet', 'tank'], 'defenders' => 'all', 'takes' => 'land',
            'share' => 0.2, 'turns' => 0],
        'strike' => ['attackers' => ['infantry', 'jet', 'tank'], 'defenders' => 'all', 'bonus' => 1.1,
            'takes' => 'land', 'share' => 0.1, 'turns' => 0],
        'siege' => ['attackers' => ['infantry', 'jet', 'tank'], 'defenders' => 'all', 'bonus' => 0.85,
            'takes' => 'land', 'share' => 0.25, 'turns' => 0],
    ],

    // 3 rounds, about 5% losses a round at even strength (some 15% a battle). 10 attacks a day; a barony takes at
    // most 3 hits a day; repeats on the same target take half as much; the target needs 30% of your score.
    'combat' => [
        'rounds' => 3,
        'luck' => [0.85, 1.15],
        'loss_rate' => 0.05,
        'turns' => 0,
        'max_attacks' => 10,
        'max_hits' => 3,
        'repeat_gain' => 0.5,
        'min_score_ratio' => 0.3,
        'morale' => [1.0, 0.9, 0.75, 0.5],
    ],

    // Covert operations cost gold, not turns. Success: your spies per acre over the target's, times a roll, must reach
    // the difficulty; a failure loses a tenth of the spies sent and may expose you.
    'ops' => [
        'scout' => ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => 5000], 'difficulty' => 0.5,
            'target' => 'enemy', 'effect' => 'reveal', 'turns' => 0],
        'unrest' => ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => 25000], 'difficulty' => 0.8,
            'target' => 'enemy', 'effect' => 'modifier', 'modifiers' => ['income' => 0.85, 'growth' => 0.5],
            'minutes' => 1440, 'turns' => 0, 'daily' => 3],
        'desertion' => ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => 80000], 'difficulty' => 1.0,
            'target' => 'enemy', 'effect' => 'destroy', 'destroys' => 'units', 'keys' => ['infantry'], 'share' => 0.05,
            'turns' => 0, 'daily' => 3],
        'dread' => ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => 80000], 'difficulty' => 1.0,
            'target' => 'enemy', 'effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.85],
            'minutes' => 1440, 'turns' => 0, 'daily' => 3],
        'sabotage' => ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => 100000], 'difficulty' => 1.2,
            'target' => 'enemy', 'effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['food', 'gold'],
            'share' => 0.05, 'turns' => 0, 'daily' => 3],
    ],

    // Treaties. Attacks need a declared war first.
    'treaties' => [
        'toll' => ['limit' => null, 'peace' => true, 'modifiers' => ['income' => 1.02]],
        'guarded' => ['limit' => null, 'peace' => true, 'defend' => 0.1, 'modifiers' => ['income' => 1.02]],
        'open' => ['limit' => null, 'peace' => true, 'aid' => true, 'modifiers' => ['income' => 1.06]],
        'watch' => ['limit' => null, 'peace' => true, 'covert' => 0.5],
        'works' => ['limit' => null, 'peace' => true, 'modifiers' => ['production.tech' => 1.1]],
        'shield' => ['limit' => 3, 'peace' => true, 'aid' => true, 'defend' => 0.2],
    ],

    'diplomacy' => [
        'require_war' => true,
        'aid_turns' => 0,
        'aid_daily' => 3,
        'aid_share' => 0.5,
        'alliance_size' => 5,
    ],

    // The ration market: up to 1,000,000 a day at a fixed 20 gold; it buys back at 7.
    'market' => [
        'food' => ['price' => 20, 'stock' => 1000000, 'max_stock' => 1000000, 'refill_per_day' => 1000000,
            'scarcity' => 0, 'sell_share' => 0.35],
    ],

    'trade' => [
        'fee' => 0.05,
        'listing_hours' => 48,
        'max_listings' => 10,
        'deal_hours' => 24,
        'max_deals' => 5,
    ],

    // Popular support, from best to worst: hunger and unpaid upkeep each push it down a step, a good year lifts it.
    'unrest' => ['levels' => ['loyal', 'uneasy', 'rioting', 'civil_war']],

    // A barony with no land left (overrun) falls dead. A baron may also abdicate; either way a fresh barony may start
    // the next day, once a round.
    'defeat' => [
        'when' => [['measure' => 'land', 'at_most' => 0, 'state' => 'dead', 'reason' => 'overrun']],
        'abdicate' => 'dead',
        'restart' => ['allowed' => true, 'cooldown_hours' => 24],
    ],

    'honours' => ['widest' => 'land', 'mightiest' => 'military', 'most_people' => 'population'],

    // Net worth: regions count most, then people and troops.
    'score' => [
        'land' => 100,
        'population' => 0.01,
        'units' => ['infantry' => 1, 'jet' => 2, 'turret' => 2, 'tank' => 8],
    ],

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes): every theme uses the serif font; players pick one
    // on the Preferences page. Ember (soot and ember) is the default; Charter is grey parchment and rust.
    'theme' => ['font' => 'serif'],
    'themes' => [
        'ember' => ['colors' => ['bg' => '#161412', 'panel' => '#221e1b', 'line' => '#3d3530', 'text' => '#e8e2da',
            'muted' => '#a39a90', 'accent' => '#d9622b', 'ok' => '#8fb36a', 'bad' => '#e5584a', 'warn' => '#e0a83a']],
        'charter' => ['colors' => ['bg' => '#ece8e1', 'panel' => '#f7f4ef', 'line' => '#c9c0b4', 'text' => '#231f1b',
            'muted' => '#6b6157', 'accent' => '#9c3b12', 'ok' => '#3d6b2a', 'bad' => '#a32418', 'warn' => '#8a5a00']],
    ],
    'default_theme' => 'ember',

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/baronies.md's prompts,
    // WebP files in assets/. Each sits beside the thing's name; a thing with no entry shows its name alone.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'land_types' => ['coast' => 'land-coast.webp', 'ridge' => 'land-ridge.webp', 'desert' => 'land-desert.webp',
            'farm' => 'land-farm.webp', 'river' => 'land-river.webp', 'foundry' => 'land-foundry.webp',
            'city' => 'land-city.webp', 'lab' => 'land-lab.webp'],
        'units' => ['infantry' => 'unit-infantry.webp', 'jet' => 'unit-jet.webp', 'turret' => 'unit-turret.webp',
            'tank' => 'unit-tank.webp', 'spy' => 'unit-spy.webp'],
        'ops' => ['scout' => 'op-scout.webp', 'unrest' => 'op-unrest.webp', 'desertion' => 'op-desertion.webp',
            'dread' => 'op-dread.webp', 'sabotage' => 'op-sabotage.webp'],
        'attack_types' => ['assault' => 'attack-assault.webp', 'strike' => 'attack-strike.webp',
            'siege' => 'attack-siege.webp'],
        'resources' => ['gold' => 'resource-gold.webp', 'food' => 'resource-food.webp', 'tech' => 'resource-tech.webp'],
    ],
];
