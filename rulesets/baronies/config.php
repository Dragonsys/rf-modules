<?php

declare(strict_types=1);

/**
 * Ruleset "baronies": Ashen Baronies. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its one rule of its own, the region bonuses, is in src/BaronyRuleset.php.
 *
 * A turn stands for one day of the barony. The numbers are balanced for this game; they are not taken from any other.
 */
return [
    'turn_model' => 'DailyTurns',
    // 40 turns a day, banked to 100; a new baron starts with 40 and is protected for its first 20 turns
    'pace' => [
        'turns_per_day' => 40,
        'max_turns' => 100,
        'start_turns' => 40,
        'protection_turns' => 20,
    ],

    // Gold pays for everything; rations feed people and troops, and 1% of the store spoils each day.
    'resources' => [
        'gold' => ['start' => 5000, 'role' => 'money'],
        'food' => ['start' => 2000, 'role' => 'food', 'decay' => 0.01],
    ],

    'population' => [
        'start' => 1200,
        'growth' => 0.03,          // 3% a day toward the housing the regions give
        'overcrowd_loss' => 0.2,   // a fifth of the people above capacity leave each day
        'food_per_person' => 0.1,
        'tax_per_person' => 1,     // gold per person a day at a 100% tax rate
        'tax_rate' => ['min' => 0, 'default' => 20, 'max' => 60],
        'starvation_loss' => 0.1,  // a day with no rations at all loses 10% of the people
        'base_housing' => 0,
    ],

    // The regions are the economy: each produces one thing. 100 acres at the start (capacity 1,575 people).
    'land' => [
        'types' => [
            'farmland' => ['start' => 30, 'housing' => 5, 'produces' => ['food' => 8]],
            'mines' => ['start' => 20, 'housing' => 5, 'produces' => ['gold' => 10]],
            'towns' => ['start' => 30, 'housing' => 40],
            'barracks' => ['start' => 10, 'housing' => 5, 'produces' => ['infantry' => 0.1]],
            'labs' => ['start' => 5, 'housing' => 10, 'upkeep' => ['gold' => 2]],
            'fortified' => ['start' => 5, 'housing' => 5, 'upkeep' => ['gold' => 1]],
        ],
        // The wasteland market: 1,500 acres at the start, 1,200 more a day up to 3,000. An acre costs 250 gold plus 2
        // for each acre the buyer holds (450 at 100 acres); 20 acres a turn; a protected newcomer may always buy 30.
        'market' => [
            'stock' => 1500,
            'max_stock' => 3000,
            'refill_per_day' => 1200,
            'price' => 250,
            'price_per_acre' => 2,
            'max_per_turn' => 20,
            'starter_acres' => 30,
        ],
    ],

    // Region bonuses (src/BaronyRuleset.php): a modifier grows with the region's share of the barony, up to max_share.
    // Labs on a fifth of the land give +20% to every region's output; fortified zones on a quarter give +50% defence.
    'region_bonuses' => [
        'labs' => ['modifiers' => ['production' => 1.0], 'max_share' => 0.2],
        'fortified' => ['modifiers' => ['defence' => 2.0], 'max_share' => 0.25],
    ],

    // The matrix is a ring: armour beats infantry, aircraft beat armour, missiles beat aircraft, and infantry overrun
    // missile sites, each at 1.5. Infantry are the cheap defence; missiles the cheap, fragile strike.
    'units' => [
        'infantry' => ['cost' => ['gold' => 60], 'upkeep' => ['gold' => 0.5], 'food' => 0.25, 'attack' => 2,
            'defence' => 3, 'sell' => 0.5, 'start' => 100, 'vs' => ['missile' => 1.5]],
        'armour' => ['cost' => ['gold' => 300], 'upkeep' => ['gold' => 2], 'food' => 0.5, 'attack' => 8,
            'defence' => 6, 'sell' => 0.5, 'vs' => ['infantry' => 1.5]],
        'aircraft' => ['cost' => ['gold' => 500], 'upkeep' => ['gold' => 4], 'food' => 0.5, 'attack' => 12,
            'defence' => 5, 'sell' => 0.5, 'vs' => ['armour' => 1.5]],
        'missile' => ['cost' => ['gold' => 250], 'upkeep' => ['gold' => 1], 'food' => 0, 'attack' => 10,
            'defence' => 1, 'sell' => 0.3, 'vs' => ['aircraft' => 1.5]],
        'spy' => ['cost' => ['gold' => 100], 'upkeep' => ['gold' => 1], 'food' => 0.25, 'attack' => 0, 'defence' => 0,
            'role' => 'agent', 'start' => 10],
    ],

    // What a turn is spent on: a day in the fields, a levy, drilling recruits, or reclaiming 2 acres of wasteland.
    'actions' => [
        'harvest' => ['turns' => 1, 'boost' => ['production.food' => 1.5]],
        'levy' => ['turns' => 1, 'boost' => ['income' => 1.5]],
        'drill' => ['turns' => 1, 'boost' => ['production.infantry' => 3]],
        'reclaim' => ['turns' => 1, 'explore' => 2, 'land_type' => 'farmland'],
    ],

    // An assault takes land; a raid sends only infantry and armour and carries off stores.
    'attack_types' => [
        'assault' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'land', 'share' => 0.08, 'turns' => 2],
        'raid' => ['attackers' => ['infantry', 'armour'], 'defenders' => 'all', 'takes' => 'resources', 'share' => 0.1,
            'turns' => 1],
    ],

    // 3 rounds, dice 0.85-1.15, 6% losses a round at even strength. 10 attacks sent a day; a barony takes at most 3
    // hits a day; each repeat on the same target takes half as much; the target needs 30% of your score.
    'combat' => [
        'rounds' => 3,
        'luck' => [0.85, 1.15],
        'loss_rate' => 0.06,
        'turns' => 2,
        'max_attacks' => 10,
        'max_hits' => 3,
        'repeat_gain' => 0.5,
        'min_score_ratio' => 0.3,
        'morale' => [1.0, 0.9, 0.75, 0.5],
    ],

    // Espionage. Success: your spies per acre over the target's, times a roll, must reach the difficulty. A failure
    // loses a tenth of the spies sent and, half the time, tells the target who sent them.
    'ops' => [
        'scout' => ['family' => 'covert', 'agent' => 'spy', 'difficulty' => 0.5, 'target' => 'enemy',
            'effect' => 'reveal', 'turns' => 1],
        'demoralize' => ['family' => 'covert', 'agent' => 'spy', 'difficulty' => 1.0, 'target' => 'enemy',
            'effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.9], 'minutes' => 480,
            'turns' => 1, 'loss' => 0.1, 'exposure' => 0.5, 'daily' => 3],
        'poison' => ['family' => 'covert', 'agent' => 'spy', 'difficulty' => 1.2, 'target' => 'enemy',
            'effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['food'], 'share' => 0.15,
            'turns' => 1, 'loss' => 0.1, 'exposure' => 0.5, 'daily' => 3],
        'pilfer' => ['family' => 'covert', 'agent' => 'spy', 'difficulty' => 1.5, 'target' => 'enemy',
            'effect' => 'steal', 'resource' => 'gold', 'share' => 0.05,
            'turns' => 1, 'loss' => 0.1, 'exposure' => 0.5, 'daily' => 3, 'repeat_cost' => 2],
    ],

    // A truce: no attacks or hostile ops, binding for two days, up to 5. A trade route: up to 3, binding for a day,
    // +5% income for both, and aid may travel along it.
    'treaties' => [
        'truce' => ['limit' => 5, 'binding_hours' => 48, 'peace' => true],
        'route' => ['limit' => 3, 'binding_hours' => 24, 'peace' => true, 'aid' => true,
            'modifiers' => ['income' => 1.05]],
    ],

    // Alliances of up to 5 barons; aid costs a turn, three times a day, at most half of each store.
    'diplomacy' => [
        'require_war' => false,
        'aid_turns' => 1,
        'aid_daily' => 3,
        'aid_share' => 0.5,
        'alliance_size' => 5,
    ],

    // The ration market: 4 gold a unit when full, up to twice that when empty, dearer for buyers who hoard; it buys
    // back at 60% of the price.
    'market' => [
        'food' => ['price' => 4, 'stock' => 20000, 'max_stock' => 50000, 'refill_per_day' => 20000, 'scarcity' => 1,
            'holdings' => 0.25, 'sell_share' => 0.6],
    ],

    'trade' => [
        'fee' => 0.05,
        'listing_hours' => 48,
        'max_listings' => 10,
        'deal_hours' => 24,
        'max_deals' => 5,
    ],

    // Popular support, from best to worst; hunger and unpaid upkeep each push it down a step, a good day lifts it.
    'unrest' => ['levels' => ['loyal', 'uneasy', 'restive', 'rebellious']],

    'honours' => ['widest' => 'land', 'mightiest' => 'military', 'most_people' => 'population'],

    // Net worth: land counts most, then people and troops.
    'score' => [
        'land' => 25,
        'population' => 1,
        'units' => ['infantry' => 2, 'armour' => 8, 'aircraft' => 12, 'missile' => 6],
    ],
];
