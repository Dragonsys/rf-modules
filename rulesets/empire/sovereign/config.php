<?php

declare(strict_types=1);

/**
 * Ruleset "sovereign": Sovereign Stars. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (inflation, tourism and trade, population, pollution, research, the
 * command ship, housing, the fleets' needs, civil war) are in src/SovereignRuleset.php.
 *
 * A turn stands for one year of the empire. People are counted in millions and food in megatons. The rules and their
 * ratios follow the 1990s door game this remakes, as recorded by playing it and reading its manual; every name and line
 * of text is new. Where the original shows no number, the figure is my own balance, marked "balance".
 */

// Every planet costs 980 credits a year to keep and has room for 12 million people (balance)
$planet = static fn(int $start, array $produces = []): array =>
    ['start' => $start, 'housing' => 12, 'upkeep' => ['credits' => 980]] + ($produces === [] ? [] : ['produces' => $produces]);

// A supply world makes 15 units' worth of craft a year, split evenly over six kinds by their weight
// (a soldier weighs 1, a fighter 1.3, a station 1.7, a general 7, a carrier 9.5, a heavy cruiser 12)
$weights = ['soldier' => 1, 'fighter' => 1.3, 'station' => 1.7, 'general' => 7, 'carrier' => 9.5, 'heavy' => 12];
$supply = array_map(static fn(float|int $w): float => round(15 / 6 / $w, 4), $weights);

// Craft: the price on the first year's spending screen, an upkeep of 1% of it a year (balance; a light cruiser's 10
// is the one the original showed), sold back for a third
$craft = static fn(int $price, int $attack, int $defence, float $food = 0.0): array => ['cost' => ['credits' => $price],
    'upkeep' => ['credits' => round($price / 100, 2)], 'food' => $food, 'attack' => $attack, 'defence' => $defence,
    'sell' => 0.333];

return [
    'turn_model' => 'DailyTurns',
    // 5 years a day with no banking, and 20 years of protection
    'pace' => [
        'turns_per_day' => 5,
        'max_turns' => 5,
        'start_turns' => 5,
        'protection_turns' => 20,
    ],

    // Credits pay for everything. The command ship is built in percent, 5 a year by itself (src/SovereignRuleset.php)
    'resources' => [
        'credits' => ['start' => 10000, 'role' => 'money'],
        'food' => ['start' => 0, 'role' => 'food'],
        'command' => ['start' => 0],
    ],

    // 40 million people at a 23% tax: each million pays 3 credits a year for each percent (2,760 at the start).
    // Births, immigration, deaths and emigration are the empire's own rules (src/SovereignRuleset.php, `people`).
    'population' => [
        'start' => 40,
        'growth' => 0,
        'overcrowd_loss' => 0.1,
        'food_per_person' => 0.375,   // megatons a year for each million people
        'tax_per_person' => 300,
        'tax_rate' => ['min' => 0, 'default' => 23, 'max' => 100],
        'starvation_loss' => 0.1,
        'base_housing' => 0,
    ],

    // Planets are the economy. A new empire holds 27: 9 ore, 9 tourism, 3 urban, 3 education, 1 each of food,
    // research and government. Tourism and urban trade earn through `earnings` below.
    'land' => [
        'types' => [
            'ore' => $planet(9, ['credits' => 2555]),
            'tourism' => $planet(9),
            'petroleum' => $planet(0, ['credits' => 2800]),   // balance until the galaxy-wide price (README)
            'food' => $planet(1, ['food' => 53]),
            'urban' => $planet(3),
            'education' => $planet(3),
            'research' => $planet(1, ['light' => 1]),
            'government' => $planet(1),
            'supply' => $planet(0, $supply),
            'antipollution' => $planet(0),
        ],
        // The planet market: 1,409 credits plus 16 for each planet the buyer holds (1,841 at 27, 1,873 at 29).
        // It opens with 300 and gains 300 a day (balance); a protected newcomer may always buy 300 in all.
        'market' => [
            'stock' => 300,
            'max_stock' => 3000,
            'refill_per_day' => 300,
            'price' => 1409,
            'price_per_acre' => 16,
            'max_per_turn' => 1000,
            'starter_acres' => 300,
        ],
    ],

    // Craft. Soldiers eat 1 megaton for every 33 (balance from the author's later notes); the rest eat nothing.
    // Fighters only attack and stations only defend; heavy cruisers do both, and the command ship strengthens them.
    // Light cruisers come only from research worlds. Generals and carriers fight not at all: an invasion needs one
    // general for every 50 soldiers and one carrier for every 100 fighters. Agents run covert ops.
    'units' => [
        'soldier' => $craft(140, 1, 1, 0.03),
        'fighter' => $craft(190, 2, 0),
        'station' => $craft(260, 0, 2),
        'general' => $craft(392, 0, 0),
        'carrier' => $craft(714, 0, 0),
        'heavy' => $craft(966, 6, 6),
        'light' => $craft(1000, 6, 6),
        'agent' => ['role' => 'agent'] + $craft(2047, 0, 0),
    ],

    // A year's supply order: the supply worlds make three times as much of one kind of craft
    'actions' => array_combine(
        array_map(static fn(string $u): string => "supply$u", array_keys($weights)),
        array_map(static fn(string $u): array => ['turns' => 1, 'boost' => ["production.$u" => 3]], array_keys($weights))
    ),

    // An invasion takes a tenth of the planets and of the credits; an ambush by soldiers alone takes nothing, but
    // stirs the target's people a step down the ladder and costs it a twentieth of its soldiers (both balance).
    'attack_types' => [
        'invasion' => ['attackers' => ['soldier', 'fighter', 'heavy', 'light'], 'defenders' => 'all',
            'takes' => 'land', 'share' => 0.1, 'turns' => 0],
        'ambush' => ['attackers' => ['soldier'], 'defenders' => ['soldier'], 'takes' => 'people', 'share' => 0.01,
            'turns' => 0],
    ],

    // 3 rounds; 20 attacks a day (the original had no limit). Troops fight weaker as the empire slides down the ladder.
    'combat' => [
        'rounds' => 3,
        'luck' => [0.9, 1.1],
        'loss_rate' => 0.05,
        'turns' => 0,
        'max_attacks' => 20,
        'max_hits' => 5,
        'repeat_gain' => 0.5,
        'min_score_ratio' => 0.2,
        'morale' => [1.0, 1.0, 0.95, 0.9, 0.85, 0.75, 0.6, 0.5],
    ],

    // Covert ops cost credits, not years (balance). Hostile ops but the spy work once a day on each target.
    'ops' => [
        'spy' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 2000], 'difficulty' => 0.4,
            'target' => 'enemy', 'effect' => 'reveal', 'turns' => 0],
        'insurgents' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 20000], 'difficulty' => 0.9,
            'target' => 'enemy', 'effect' => 'modifier', 'modifiers' => ['income' => 0.85, 'growth' => 0.5],
            'minutes' => 1440, 'turns' => 0, 'daily' => 1],
        'dissension' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 30000], 'difficulty' => 1.0,
            'target' => 'enemy', 'effect' => 'destroy', 'destroys' => 'units', 'keys' => ['soldier'], 'share' => 0.05,
            'turns' => 0, 'daily' => 1],
        'demoralize' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 30000], 'difficulty' => 1.0,
            'target' => 'enemy', 'effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.85],
            'minutes' => 1440, 'turns' => 0, 'daily' => 1],
        'bombing' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 40000], 'difficulty' => 1.1,
            'target' => 'enemy', 'effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['food'], 'share' => 0.3,
            'turns' => 0, 'daily' => 1],
        'hostages' => ['family' => 'covert', 'agent' => 'agent', 'cost' => ['credits' => 50000], 'difficulty' => 1.3,
            'target' => 'enemy', 'effect' => 'steal', 'resource' => 'credits', 'share' => 0.05, 'turns' => 0,
            'daily' => 1],
    ],

    // Treaties bind for three days (balance), and while they bind neither side may attack the other
    'treaties' => [
        'neutrality' => ['limit' => null, 'binding_hours' => 72, 'peace' => true],
        'freetrade' => ['limit' => null, 'binding_hours' => 72, 'peace' => true, 'modifiers' => ['income' => 1.03]],
        'minor' => ['limit' => null, 'binding_hours' => 72, 'peace' => true, 'defend' => 0.1],
        'total' => ['limit' => null, 'binding_hours' => 72, 'peace' => true, 'defend' => 0.25],
        'armed' => ['limit' => null, 'binding_hours' => 72, 'peace' => true, 'defend' => 0.3],
        'cruiser' => ['limit' => null, 'binding_hours' => 72, 'peace' => true, 'defend' => 0.2],
    ],

    'diplomacy' => [
        'require_war' => false,
        'alliance_size' => 5,
    ],

    // The food market opens with 70,000 megatons at about 50 credits. It gets dearer as its stock runs down and for
    // an empire that already holds food (so food can't be bought cheap and sold back); it buys at a third.
    'market' => [
        'food' => ['price' => 38.5, 'stock' => 70000, 'max_stock' => 100000, 'refill_per_day' => 10000,
            'scarcity' => 1, 'holdings' => 1, 'sell_share' => 0.33],
    ],

    // Deals wait 4 days for an answer
    'trade' => [
        'fee' => 0.05,
        'deal_hours' => 96,
        'max_deals' => 5,
    ],

    // Passing freighters (RealmForge 0.4's offers; balance, the original's numbers aren't recorded). Each day an empire
    // may be hailed by a grain freighter selling 100 megatons at 25 credits (half the market), a hauler buying 100
    // megatons at 30 (the market buys at about 17), or a merchant convoy that lifts tax and the worlds' credits 5% for
    // a day for 10,000 credits (about 13,000 more at the start). Each stays a day, one of a kind at a time.
    'offers' => [
        'grain_freighter' => ['price' => ['credits' => 2500], 'gives' => ['resources' => ['food' => 100]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.2],
        'food_hauler' => ['price' => ['food' => 100], 'gives' => ['resources' => ['credits' => 3000]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.1],
        'merchant_convoy' => ['price' => ['credits' => 10000],
            'gives' => ['effects' => ['modifiers' => ['income' => 1.05, 'production.credits' => 1.05], 'hours' => 24]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.1],
    ],

    // The pick-five lottery (RealmForge 0.4's module API 2; the module is modules/empire/lottery in the add-ons). A
    // ticket is staked and its prizes paid in credits, at most 2,500 a ticket and 3 tickets a day, with no turn cost
    // (balance). `allow` lets the draw pay credits and post notices, and nothing else.
    'modules' => [
        'lottery' => ['resource' => 'credits', 'max_stake' => 2500, 'daily' => 3, 'allow' => ['credits', 'notice']],
    ],

    // The insurgency ladder, from best to worst (effects in `ladder` below)
    'unrest' => ['levels' => ['peaceful', 'mild', 'riots', 'demonstrations', 'conflict', 'violence', 'revolution',
        'coup']],

    // Rules of the empire's own (src/SovereignRuleset.php).
    //
    // inflation: craft cost and every upkeep grow with the empire, from `base` planets (floors below it)
    'inflation' => ['base' => 27, 'unit_cost' => 0.004, 'upkeep' => 0.002, 'floor' => 0.9],
    // earnings that fall down the ladder: tourism 2,920 credits a planet, urban trade 210; ore doesn't care
    'earnings' => [
        'tourism' => ['credits' => 2920, 'ladder' => [1.0, 0.7, 0.45, 0.25, 0.15, 0.08, 0.02, 0.0], 'pollution' => 2.0],
        'urban' => ['credits' => 210, 'ladder' => [1.0, 1.0, 0.9, 0.8, 0.7, 0.5, 0.3, 0.0]],
    ],
    // people each year, in millions: births 4.2 for each urban world plus 1% of the people; 17 immigrants for each
    // education world, less as the worlds fill and as tax rises above 23%; 1% die; emigrants are 10% of the people
    // times how full the worlds are, more under pollution. (Fitted to the first two years I recorded: +63M, then +59M.)
    'people' => [
        'births_per_urban' => 4.2,
        'birth_rate' => 0.01,
        'immigrants_per_school' => 17,
        'crowding_drag' => 0.1,
        'tax_par' => 23,
        'tax_drag' => 0.02,
        'death_rate' => 0.01,
        'emigration' => 0.1,
        'pollution_flight' => 5.0,
        'ladder' => [1.0, 1.0, 0.8, 0.6, 0.5, 0.4, 0.2, 0.1],
    ],
    // each petroleum world adds a point of pollution, each anti-pollution world clears 4; tourism falls by twice the
    // share of polluted worlds
    'pollution' => ['per_petroleum' => 1, 'cleared' => 4],
    // each research world lifts planet output by 0.5%, up to 25%
    'research' => ['per_world' => 0.005, 'max' => 0.25],
    // the command ship: 5% a year up to 100%; at 100% it doubles the heavy cruisers' strength
    'command' => ['resource' => 'command', 'per_year' => 5, 'max' => 100, 'unit' => 'heavy'],
    // a government world houses 50 generals or 300 agents
    'housing' => ['land' => 'government', 'units' => ['general' => 50, 'agent' => 300]],
    // an invasion needs a general for every 50 soldiers and a carrier for every 100 fighters
    'escorts' => ['soldier' => ['general', 50], 'fighter' => ['carrier', 100]],
    // hunger pushes 2 steps down the ladder, unpaid bills 1 (none with a government world for every 10 planets),
    // a tax above 50% 1; otherwise a step up. From `violence` down, civil war takes 2% of planets and people a year
    // for each step.
    'ladder' => ['hungry' => 2, 'unpaid' => 1, 'calming_ratio' => 0.1, 'riot_tax' => 50, 'civil_war_from' => 5,
        'civil_war_loss' => 0.02],

    // The day's top empire receives a purse (balance)
    'daily_prize' => ['top' => 1, 'resources' => ['credits' => 25000]],

    // Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players). The strategy reads the supply orders from their
    // boosts, so only the names are set.
    'computer' => [
        'names' => [
            'players' => ['Vega', 'Orion', 'Kepler', 'Nova', 'Lyra', 'Altair', 'Sirius', 'Talos', 'Pulsar', 'Rigel'],
            'empires' => ['Vega Reach', 'Kepler Union', 'The Orion Concord', 'Altair Dominion', 'Tau Ceti League',
                'Lyran Combine', 'Sol Meridian', 'Rigel Compact', 'Nova Syndicate'],
        ],
    ],

    'honours' => ['planets' => 'land', 'weapons' => 'military', 'people' => 'population'],

    // Net worth: 10 for each planet, a fortieth for each million people, and craft by strength
    'score' => [
        'land' => 10,
        'population' => 0.025,
        'units' => ['soldier' => 0.002, 'fighter' => 0.002, 'station' => 0.003, 'heavy' => 0.01, 'light' => 0.01],
    ],

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes); players pick one on the Preferences page. Deep
    // space (the dark between stars, in cyan) is the default; Bridge is a ship's amber console in a fixed-width font.
    'theme' => ['font' => 'system'],
    'themes' => [
        'deepspace' => ['colors' => ['bg' => '#070b14', 'panel' => '#0f1626', 'line' => '#22304a', 'text' => '#dbe4f2',
            'muted' => '#8796b0', 'accent' => '#4fd1e0', 'ok' => '#5fd38d', 'bad' => '#ff6b6b', 'warn' => '#f5c451']],
        'bridge' => ['colors' => ['bg' => '#0d0b08', 'panel' => '#1a1610', 'line' => '#3a3122', 'text' => '#f0e6d2',
            'muted' => '#a69a82', 'accent' => '#ffb347', 'ok' => '#9ad16b', 'bad' => '#ff7a5c', 'warn' => '#ffd166'], 'font' => 'mono'],
    ],
    'default_theme' => 'deepspace',
];
