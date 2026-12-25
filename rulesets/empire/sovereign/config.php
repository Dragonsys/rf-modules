<?php

declare(strict_types=1);

/**
 * Ruleset "sovereign": Sovereign Stars. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (inflation, tourism and trade, population, pollution, research and its
 * discoveries, the command ship, housing, the fleets' needs, the fronts of an invasion, the draft, fuel prices, the
 * superweapons, the black market, the overseer, civil war) are in src/SovereignRuleset.php.
 *
 * A turn stands for one year of the empire. People are counted in millions and food in megatons. The rules and their
 * ratios follow the 1990s door game this remakes, as recorded by playing it and reading its manual; every name and line
 * of text is new. Where the original shows no number, the figure is my own balance, marked "balance": that covers the
 * pirate bands, the superweapons and the black market, the bank, the overseer's tax, the discoveries and the net worth
 * weights.
 */

// Every planet costs 980 credits a year to keep and has room for 12 million people (balance)
$planet = static fn(int $start, array $produces = []): array =>
    ['start' => $start, 'housing' => 12, 'upkeep' => ['credits' => 980]] + ($produces === [] ? [] : ['produces' => $produces]);

// A shipyard world makes 15 units' worth of craft a year, split over six kinds by the ruler's shipyard setting and by each
// kind's weight (a soldier weighs 1, a fighter 1.3, a station 1.7, a general 7, a carrier 9.5, a heavy cruiser 12). All of
// it to one kind would be 15 marines, 11.5 strikecraft, 8.8 forts, 2.1 commanders, 1.6 tenders or 1.25 battlecruisers.
$weights = ['soldier' => 1, 'fighter' => 1.3, 'station' => 1.7, 'general' => 7, 'carrier' => 9.5, 'heavy' => 12];
$supply = array_map(static fn(float|int $w): float => round(15 / $w, 4), $weights);

// Craft: the price on the first year's spending screen, an upkeep of 1% of it a year (balance; a light cruiser's 10
// is the one the original showed), sold back for a third
$craft = static fn(int $price, int $attack, int $defence, float $food = 0.0): array => ['cost' => ['credits' => $price],
    'upkeep' => ['credits' => round($price / 100, 2)], 'food' => $food, 'attack' => $attack, 'defence' => $defence,
    'sell' => 0.333];

// One of the nine pirate bands. Tier $t scales its craft, its loot and what it gains each hour; it starts with the planets
// given, and has a $chance each day to strike an empire out of protection, taking $share of its stores and planets. Its
// commanders and tenders cover its marines and strikecraft, so a strike is an invasion on three fronts like any other.
// It keeps half of what it takes and grows a little with each win. Balance, not recorded.
$band = static function (float $t, array $land, float $chance, float $share): array {
    $n = static fn(float $base): int => (int)round($base * $t);
    $units = ['soldier' => $n(300), 'fighter' => $n(60), 'station' => $n(40), 'general' => $n(9),
        'carrier' => max(1, (int)ceil($n(90) / 100)), 'heavy' => max(1, $n(3))];
    return [
        'units' => $units,
        'loot' => ['credits' => $n(15000), 'food' => $n(3000)],
        'land' => $land,
        'refill' => ['every' => 1, 'units' => ['soldier' => $n(3), 'fighter' => max(1, $n(1)), 'station' => max(1, $n(1))],
            'loot' => ['credits' => $n(250), 'food' => $n(50)]],
        'cap' => ['units' => array_map(static fn(int $v): int => (int)ceil($v * 1.5), $units),
            'loot' => ['credits' => $n(60000), 'food' => $n(12000)],
            'land' => array_map(static fn(int $v): int => $v * 2, $land)],
        'strike' => ['attack' => 'invasion', 'chance' => $chance, 'share' => $share, 'takes' => ['resources', 'land'],
            'grudge' => 0.4, 'keep' => 0.5, 'grow' => 0.03],
    ];
};

// A covert op: operatives sent for credits, at no turns, on an enemy unless said otherwise, and once a day on each target
// (0: no limit)
$op = static fn(int $credits, float $difficulty, array $effect, int $perTarget = 1, string $target = 'enemy'): array =>
    ['family' => 'covert', 'agent' => 'agent', 'cost' => $credits > 0 ? ['credits' => $credits] : [],
        'difficulty' => $difficulty, 'target' => $target, 'turns' => 0] + $effect
    + ($perTarget > 0 ? ['daily_per_target' => $perTarget] : []);

// A treaty binds for three days unless its proposer picks another length, from a day to ten (balance); while it binds,
// neither side may attack the other
$treaty = static fn(array $terms = []): array => $terms + ['limit' => null, 'binding_hours' => 72, 'peace' => true,
    'custom' => ['binding_hours' => [24, 240]]];

return [
    'turn_model' => 'DailyTurns',
    // 5 years a day with no banking, and 30 years (six days) of protection, long enough to build up before the pirates
    // come calling
    'pace' => [
        'turns_per_day' => 5,
        'max_turns' => 5,
        'start_turns' => 5,
        'protection_turns' => 30,
    ],

    // Credits pay for everything. The command ship is built in percent, 5 a year by itself (src/SovereignRuleset.php).
    // Bank deposits and the three superweapons are safe from attacks and pirates, and stay off the markets; the ransom op
    // alone reaches the deposits (`ransom` below). Bombs come only from the black market (`offers`).
    'resources' => [
        'credits' => ['start' => 10000, 'role' => 'money'],
        'food' => ['start' => 0, 'role' => 'food'],
        'command' => ['start' => 0],
        'deposits' => ['start' => 0, 'safe' => true, 'trade' => false],
        'nova_bomb' => ['start' => 0, 'safe' => true, 'trade' => false],
        'toxin_bomb' => ['start' => 0, 'safe' => true, 'trade' => false],
        'psionic_bomb' => ['start' => 0, 'safe' => true, 'trade' => false],
    ],

    // What each ruler sets for the empire (RealmForge 0.2, docs/RULESETS.md "empire_settings"):
    // - the shipyards' split: whole percents of a shipyard world's work for each kind of craft but marines, which get what
    //   is left. It starts about even over the six kinds (17, 17, 17, 17, 16 and 16).
    // - the draft rate, up to 30%: the share of the people called up as marines when the empire is invaded (`callup`).
    'empire_settings' => [
        'shipyard_mix' => ['kind' => 'shares', 'targets' => ['fighter', 'station', 'general', 'carrier', 'heavy'],
            'rest' => 'soldier', 'start' => ['fighter' => 17, 'station' => 17, 'general' => 17, 'carrier' => 16, 'heavy' => 16]],
        'draft' => ['kind' => 'rate', 'min' => 0, 'max' => 30, 'start' => 5],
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
    // research and government. Tourism and urban trade earn through `earnings` below. A fuel world's credits depend on
    // how many fuel worlds the whole galaxy holds (`fuel_prices` below; its 2,400 here is what it earns before the round has
    // numbers, kept a little under a mining world's 2,555 because computer rulers read this figure as the income and would
    // otherwise turn most of their land into wells). Shipyards split their work as the ruler sets (`shipyard_mix`). Ruins are planets a superweapon has
    // laid waste: they shelter and make nothing, cost nothing to hold, can't be bought or settled, and are cleared back
    // into planets by the `reclaim` action.
    'land' => [
        'types' => [
            'ore' => $planet(9, ['credits' => 2555]),
            'tourism' => $planet(9),
            'petroleum' => $planet(0, ['credits' => 2400]),
            'food' => $planet(1, ['food' => 53]),
            'urban' => $planet(3),
            'education' => $planet(3),
            'research' => $planet(1, ['light' => 1]),
            'government' => $planet(1),
            'supply' => $planet(0, $supply) + ['mix' => 'shipyard_mix'],
            'antipollution' => $planet(0),
            'ruin' => ['start' => 0, 'housing' => 0, 'settle' => false],
        ],
        // The planet market: 1,031 credits plus 30 for each planet the buyer holds, so a planet still costs 1,841 at 27 as
        // in the original (1,409 plus 16 for each planet held) but 10,000 at 300 and 25,000 at 800. The engine's price is a
        // straight line in the buyer's planets, so the steeper slope is the only way to make a big empire pay more. It is
        // my balance: with the original's 16 the computer rulers ended a round with 25 to 35 million credits and nothing
        // to spend them on, while at 40 one poor empire in a test round bought itself into unpaid bills.
        // It opens with 300 and gains 100 a day (balance: at 300 a day the computer rulers outgrew their farms and their
        // upkeep); a protected newcomer may always buy 100 in all.
        'market' => [
            'stock' => 300,
            'max_stock' => 3000,
            'refill_per_day' => 100,
            'price' => 1031,
            'price_per_acre' => 30,
            'max_per_turn' => 1000,
            'starter_acres' => 100,
        ],
    ],

    // Craft. Soldiers eat 1 megaton for every 33 (balance from the author's later notes); the rest eat nothing.
    // Fighters only attack and stations only defend; heavy cruisers do both, and the command ship strengthens them.
    // Light cruisers come only from research worlds (their opening volleys are five free rounds before the battle), never
    // go to an ally's defence, and so do not count in a pact. The mothership, found by the laboratories and never more
    // than one, carries a hundred thousand fighters. Generals and carriers fight not at all: an invasion needs one general
    // for every 50 soldiers and one carrier for every 100 fighters. Agents run covert ops.
    'units' => [
        'soldier' => $craft(140, 1, 1, 0.03),
        'fighter' => $craft(190, 2, 0),
        'station' => $craft(260, 0, 2),
        'general' => $craft(392, 0, 0),
        'carrier' => $craft(714, 0, 0),
        'heavy' => $craft(966, 6, 6),
        'light' => $craft(1000, 6, 6) + ['buyable' => false, 'lends' => false, 'first_strike' => 5],
        'mothership' => $craft(500000, 0, 0) + ['buyable' => false, 'lends' => false, 'max' => 1],
        'agent' => ['role' => 'agent'] + $craft(2047, 0, 0),
    ],

    // Shipyards no longer take a year's order: each ruler's `shipyard_mix` sets what they make, all the time.

    // An invasion takes a tenth of the planets and of the credits; a raid by marines alone takes nothing and brings no
    // treaty help to its target, but stirs the target's people a step down the ladder and costs it a twentieth of its
    // marines (both balance). Raids on the pirate bands (hunts) take half their loot and planets, even under
    // protection, and count outside the day's attacks. The three superweapons need no battle and are used up
    // (`superweapons` below); each costs no attack slot and is capped each day.
    'attack_types' => [
        'invasion' => ['attackers' => ['soldier', 'fighter', 'heavy', 'light'], 'defenders' => 'all',
            'takes' => 'land', 'share' => 0.1, 'turns' => 0],
        'ambush' => ['attackers' => ['soldier'], 'defenders' => ['soldier'], 'takes' => 'people', 'share' => 0.01,
            'turns' => 0, 'allies' => false],
        'hunt' => ['target' => 'raiders', 'attackers' => ['soldier', 'fighter', 'heavy', 'light'], 'defenders' => 'all',
            'takes' => 'loot', 'share' => 0.5, 'turns' => 0, 'in_protection' => true, 'counts' => false],
        'nova' => ['battle' => false, 'takes' => 'none', 'share' => 0.25, 'turns' => 0,
            'consumes' => ['nova_bomb' => 1], 'daily' => 1, 'counts' => false],
        'toxin' => ['battle' => false, 'takes' => 'none', 'share' => 0.15, 'turns' => 0,
            'consumes' => ['toxin_bomb' => 1], 'daily' => 2, 'counts' => false],
        'psionic' => ['battle' => false, 'takes' => 'none', 'share' => 0.1, 'turns' => 0,
            'consumes' => ['psionic_bomb' => 1], 'daily' => 2, 'counts' => false],
    ],

    // 3 rounds; 20 attacks a day (the original had no limit). Troops fight weaker as the empire slides down the ladder.
    // An invasion is fought on three fronts at once, marines against marines, strikecraft against forts and cruisers
    // against cruisers, and is won by taking two of the three (src/SovereignRuleset.php fights the other attacks as one
    // battle, `engagements`). An empire may give up its protection early to attack.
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
        'fronts' => [
            ['attackers' => ['soldier'], 'defenders' => ['soldier']],
            ['attackers' => ['fighter'], 'defenders' => ['station']],
            ['attackers' => ['heavy', 'light'], 'defenders' => ['heavy', 'light']],
        ],
        'win' => 'most',
        'leave_protection' => true,
    ],

    // The nine pirate bands (RealmForge 0.3, "raiders"): they belong to no empire, sit on loot and planets that a hunt
    // takes half of, gain troops and loot every hour up to a cap, and each remembers who hunted it last and strikes back
    // at it more often. A strike takes a share of an unprotected empire's credits, food and planets, never what is safe.
    // The bands rise in strength from the Dust Jackals to the Redmoon Syndicate. Balance, not recorded.
    'raiders' => ['camps' => [
        'dustjackals' => $band(1, ['ore' => 2], 0.05, 0.03),
        'riftcutters' => $band(2, ['ore' => 2, 'tourism' => 2], 0.06, 0.035),
        'blackcomet' => $band(3.5, ['ore' => 3, 'petroleum' => 2], 0.07, 0.04),
        'ironhalo' => $band(5, ['ore' => 3, 'supply' => 2], 0.08, 0.045),
        'scrapkings' => $band(7, ['ore' => 2, 'tourism' => 4, 'petroleum' => 2], 0.09, 0.05),
        'voidwolves' => $band(10, ['ore' => 4, 'supply' => 4], 0.10, 0.06),
        'hollowcrown' => $band(14, ['ore' => 4, 'tourism' => 6, 'research' => 2], 0.11, 0.07),
        'emberfleet' => $band(19, ['petroleum' => 4, 'supply' => 6, 'urban' => 2], 0.12, 0.085),
        'redmoon' => $band(26, ['ore' => 8, 'tourism' => 8, 'supply' => 6], 0.14, 0.10),
    ]],

    // Covert ops cost credits, not years (balance). Hostile ops but spying work once a day on each target, and the
    // lasting ones take twelve hours to bite after they are cast. Pirate spying costs nothing.
    'ops' => [
        'spy' => $op(2000, 0.4, ['effect' => 'reveal'], 0),
        'treaties' => $op(2000, 0.4, ['effect' => 'reveal', 'reveals' => 'treaties'], 0),
        'insurgents' => $op(20000, 0.9, ['effect' => 'unrest', 'steps' => 1, 'delay_minutes' => 720]),
        'dissension' => $op(30000, 1.0, ['effect' => 'destroy', 'destroys' => 'units', 'keys' => ['soldier'], 'share' => 0.05,
            'delay_minutes' => 720]),
        'demoralize' => $op(30000, 1.0, ['effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.85],
            'minutes' => 1440, 'delay_minutes' => 720]),
        'bribe' => $op(25000, 1.0, ['effect' => 'modifier', 'modifiers' => ['covert_defence' => 0.5], 'minutes' => 1440,
            'delay_minutes' => 720]),
        'bombing' => $op(40000, 1.1, ['effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['food'], 'share' => 0.3]),
        'hostages' => $op(50000, 1.3, ['effect' => 'steal', 'resource' => 'credits', 'share' => 0.05]),
        // sees a pirate band's craft, loot and planets, free; a band has no operatives of its own to outmatch yours
        'scout_pirates' => $op(0, 0.4, ['effect' => 'reveal'], 0, 'raiders'),
    ],

    // Treaties (RealmForge 0.3's custom terms): each binds three days unless its proposer picks from one to ten, and while
    // it binds neither side may attack the other. The marine pact sends only marines, the screen only battlecruisers, and
    // the chosen pact sends a share both sides set (all craft but the frigates, which never go).
    'treaties' => [
        'neutrality' => $treaty(),
        'freetrade' => $treaty(['modifiers' => ['income' => 1.03]]),
        'minor' => $treaty(['defend' => 0.1]),
        'total' => $treaty(['defend' => 0.25]),
        'armed' => $treaty(['defend' => ['soldier' => 0.3]]),
        'cruiser' => $treaty(['defend' => ['heavy' => 0.2]]),
        'charter' => $treaty(['defend' => 0.15, 'custom' => ['defend' => [0.05, 0.4], 'binding_hours' => [24, 240]]]),
    ],

    'diplomacy' => [
        'require_war' => false,
        'alliance_size' => 5,
    ],

    // The food market opens with 70,000 megatons at about 50 credits and gains 25,000 a day (balance, enough to keep a
    // growing empire fed). It gets dearer as its stock runs down and for an empire that already holds food (so food can't
    // be bought cheap and sold back); it buys at a third.
    'market' => [
        'food' => ['price' => 38.5, 'stock' => 70000, 'max_stock' => 100000, 'refill_per_day' => 25000,
            'scarcity' => 1, 'holdings' => 1, 'sell_share' => 0.33],
    ],

    // Deals wait 4 days for an answer
    'trade' => [
        'fee' => 0.05,
        'deal_hours' => 96,
        'max_deals' => 5,
    ],

    // Offers (RealmForge 0.4; balance, the original's numbers aren't recorded). Passing freighters: each day an empire
    // may be hailed by a grain freighter selling 100 megatons at 25 credits (half the market), a hauler buying 100
    // megatons at 30 (the market buys at about 17), or a merchant convoy that lifts tax and the worlds' credits 5% for
    // a day for 10,000 credits (about 13,000 more at the start). Each stays a day, one of a kind at a time.
    // The black market: an empire with more operatives than planets may be offered a superweapon for a day, picked by the
    // class's offersFor() (`black_market` below), not by a chance here.
    'offers' => [
        'grain_freighter' => ['price' => ['credits' => 2500], 'gives' => ['resources' => ['food' => 100]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.2],
        'food_hauler' => ['price' => ['food' => 100], 'gives' => ['resources' => ['credits' => 3000]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.1],
        'merchant_convoy' => ['price' => ['credits' => 10000],
            'gives' => ['effects' => ['modifiers' => ['income' => 1.05, 'production.credits' => 1.05], 'hours' => 24]],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.1],
        'black_nova' => ['price' => ['credits' => 600000], 'gives' => ['resources' => ['nova_bomb' => 1]],
            'hours' => 24, 'max_open' => 1],
        'black_toxin' => ['price' => ['credits' => 250000], 'gives' => ['resources' => ['toxin_bomb' => 1]],
            'hours' => 24, 'max_open' => 1],
        'black_psionic' => ['price' => ['credits' => 250000], 'gives' => ['resources' => ['psionic_bomb' => 1]],
            'hours' => 24, 'max_open' => 1],
    ],

    // The pick-five lottery (RealmForge 0.4's module API 2; the module is modules/empire/lottery in the add-ons). A
    // ticket is staked and its prizes paid in credits, at most 2,500 a ticket and 3 tickets a day, with no turn cost
    // (balance). `allow` lets the draw pay credits and post notices, and nothing else.
    'modules' => [
        'lottery' => ['resource' => 'credits', 'max_stake' => 2500, 'daily' => 3, 'allow' => ['credits', 'notice']],
    ],

    // The overseer and the bank (RealmForge 0.3, "pools", "shared_tax" and "bank"). The overseer's pool starts a round
    // with 50,000 credits and takes 3% on top of every empire's upkeep (the rate drifts between 1% and 6% a day); each
    // day 30% of it is shared out among the empires, a calm empire drawing more than a restless one (`overseer_share`), and it
    // pays the day's Sovereign's Purse. The bank turns credits into safe deposits (1% each way), pays 1% a day on them (up
    // to 50,000 a payment), and sells three holdings: a three-day note, a five-day bond and a seven-day long bond. Credits
    // in any of them are out of everybody's reach, which is what they are for, so they pay little: about a seventh of a
    // percent a day, 0.4%, 0.7% and 1% at the end of the term, each rising a little for every 100,000 in the overseer's
    // pool (up to 0.6%, 1% and 1.5%). Balance, not recorded. A single bond that paid 10% in five days, rising to 20%, would
    // be a money machine once the computer rulers hold a hundred million credits in bonds. Those rulers (the engine's own
    // strategy, docs/RULESETS.md#computer-players) put what they have to spare into every holding of seven days or less
    // that they do not hold yet, half of what is left each time, so three kinds keep most of a hoard in the bank, safe
    // from raids, until the terms end. Nothing in `computer` is needed for that.
    'pools' => ['overseer' => ['resource' => 'credits', 'start' => 50000]],
    'shared_tax' => ['pool' => 'overseer', 'of' => 'upkeep', 'rate' => 0.03, 'min' => 0.01, 'max' => 0.06, 'drift' => 0.005,
        'payout' => 0.3, 'weight' => 'equal'],
    'bank' => [
        'accounts' => ['savings' => ['from' => 'credits', 'to' => 'deposits', 'rate' => 1, 'fee' => 0.01]],
        'interest' => ['deposits' => ['rate' => 0.01, 'every' => 24, 'cap' => 50000]],
        'holdings' => [
            'note' => ['resource' => 'credits', 'term' => 3, 'rate' => 0.004,
                'floats' => ['pool' => 'overseer', 'per' => 100000, 'step' => 0.0005, 'min' => 0.003, 'max' => 0.006]],
            'bond' => ['resource' => 'credits', 'term' => 5, 'rate' => 0.007,
                'floats' => ['pool' => 'overseer', 'per' => 100000, 'step' => 0.001, 'min' => 0.005, 'max' => 0.01]],
            'long_bond' => ['resource' => 'credits', 'term' => 7, 'rate' => 0.01,
                'floats' => ['pool' => 'overseer', 'per' => 100000, 'step' => 0.0015, 'min' => 0.008, 'max' => 0.015]],
        ],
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
    // fuel prices: a fuel world earns `constant` credits over the share of the galaxy's planets that are fuel worlds,
    // between `min` and `max` (100,000 at the top: about 2,800 when one planet in ten is fuel). The original's floor of
    // 700 sat under the 980 a planet costs a year, so once wells were common each one lost money and the pollution ruined
    // the resorts; here the floor is 1,400, which covers a planet's bill until an empire holds about 240 of them (balance,
    // from a test round).
    'fuel_prices' => ['land' => 'petroleum', 'resource' => 'credits', 'constant' => 280, 'min' => 1400, 'max' => 100000],
    // each research world lifts planet output by 0.5%, up to 25%. Each year the laboratories may also find something: a
    // 0.4% chance for each laboratory world (balance); the find is one of the list, drawn by weight, and the mothership
    // only while the empire has none.
    'research' => [
        'per_world' => 0.005,
        'max' => 0.25,
        'discoveries' => ['chance' => 0.004, 'list' => [
            'warships' => ['weight' => 4, 'units' => ['light' => 4]],
            'harvest' => ['weight' => 3, 'resources' => ['food' => 300]],
            'trade_secret' => ['weight' => 2, 'resources' => ['credits' => 15000]],
            'mothership' => ['weight' => 1, 'units' => ['mothership' => 1]],
        ]],
    ],
    // the command ship: 5% a year up to 100%; at 100% it doubles the heavy cruisers' strength
    'command' => ['resource' => 'command', 'per_year' => 5, 'max' => 100, 'unit' => 'heavy'],
    // a government world houses 50 generals or 300 agents
    'housing' => ['land' => 'government', 'units' => ['general' => 50, 'agent' => 300]],
    // an invasion (or a hunt) needs a general for every 50 soldiers and a carrier for every 100 fighters; the mothership
    // carries a hundred thousand fighters. The craft no commander or tender covers stay out of the battle.
    'escorts' => ['soldier' => ['general', 50], 'fighter' => ['carrier', 100]],
    'mothership' => ['unit' => 'mothership', 'carries' => 'fighter', 'count' => 100000],
    // which attacks need that cover, and which are fought on the three fronts; any other is one plain battle
    'engagements' => ['escorts' => ['invasion', 'hunt'], 'fronts' => ['invasion']],
    // the draft: when invaded, each million people the draft rate calls up makes 100 extra marines for that battle. A
    // tenth of those that live stay in the ranks; the rest go home, and the people that died or stayed are gone.
    'callup' => ['setting' => 'draft', 'types' => ['invasion'], 'unit' => 'soldier', 'per_million' => 100, 'keep' => 0.1],
    // The superweapons, no battle and used up. Each damage is a multiple of its attack type's `share`: `land` (and the
    // planets it `becomes`, at most `max` of them in all), `people`, `resources` and `units` (what share of each kind is
    // lost) and `order` (steps down the ladder); `effects` are timed. A `dud` share of them (rolled 0 to 1) does nothing
    // but is still spent, and nothing stops one. Balance, not recorded.
    'superweapons' => [
        // a nova bomb ruins 25% of the planets (at most 300) and kills 10% of the people
        'nova' => ['dud' => 0.1, 'land' => ['share' => 1.0, 'becomes' => 'ruin', 'max' => 300], 'people' => 0.4],
        // a toxin bomb kills 15% of the people and spoils 30% of the food
        'toxin' => ['dud' => 0.15, 'people' => 1.0, 'resources' => ['food' => 2.0]],
        // a psionic bomb drives 10% of the marines to desert, sends the people two steps down the ladder, and the target's
        // craft fight at 80% for a day
        'psionic' => ['dud' => 0.15, 'units' => ['soldier' => 1.0], 'order' => 2,
            'effects' => [['side' => 'defender', 'modifier' => 'attack', 'value' => 0.8, 'minutes' => 1440],
                ['side' => 'defender', 'modifier' => 'defence', 'value' => 0.8, 'minutes' => 1440]]],
    ],
    // the black market: an empire with more operatives than `agents_per_planet` times its planets may be offered a bomb
    // each day, each kind with its own chance
    'black_market' => ['unit' => 'agent', 'agents_per_planet' => 1.0, 'offers' => ['black_nova' => 0.03, 'black_toxin' => 0.06,
        'black_psionic' => 0.06]],
    // the ransom op also reaches the resource named, as much of it as it takes of the credits
    'ransom' => ['hostages' => 'deposits'],
    // how much of the overseer's daily share an empire draws at each step of the ladder, from calm to a junta
    'overseer_share' => ['order' => [1.0, 0.9, 0.75, 0.6, 0.45, 0.3, 0.15, 0.05]],
    // hunger pushes 2 steps down the ladder, unpaid bills 1 (none with a government world for every 10 planets),
    // a tax above 50% 1; otherwise a step up. From `violence` down, civil war takes 2% of planets and people a year
    // for each step.
    'ladder' => ['hungry' => 2, 'unpaid' => 1, 'calming_ratio' => 0.1, 'riot_tax' => 50, 'civil_war_from' => 5,
        'civil_war_loss' => 0.02],

    // What a ruler pays for with credits rather than turns (RealmForge 0.2, "ruleset_actions"): reclaiming ruins turns a
    // planet of them back into any kind of planet for 600 credits, up to 300 at a time. Balance.
    'ruleset_actions' => [
        'reclaim' => ['params' => ['item', 'amount'], 'items' => ['ore', 'tourism', 'petroleum', 'food', 'urban', 'education',
            'research', 'government', 'supply', 'antipollution'], 'max_amount' => 300, 'turns' => 0,
            'cost' => ['credits' => 600], 'convert' => ['from' => 'ruin', 'to' => 'item', 'acres' => 1]],
    ],

    // The overseer pays the day's top empire a purse (balance), out of its pool as far as the pool holds it
    'daily_prize' => ['top' => 1, 'resources' => ['credits' => 25000], 'pool' => 'overseer'],

    // Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players). The shipyards are set to craft that fight
    // and cover an invasion, and the draft to a tenth of the people; the rest is the engine's own strategy.
    'computer' => [
        'names' => [
            'players' => ['Vega', 'Orion', 'Kepler', 'Nova', 'Lyra', 'Altair', 'Sirius', 'Talos', 'Pulsar', 'Rigel'],
            'empires' => ['Vega Reach', 'Kepler Union', 'The Orion Concord', 'Altair Dominion', 'Tau Ceti League',
                'Lyran Combine', 'Sol Meridian', 'Rigel Compact', 'Nova Syndicate'],
        ],
        'settings' => ['shipyard_mix' => ['fighter' => 15, 'station' => 10, 'general' => 10, 'carrier' => 5, 'heavy' => 20],
            'draft' => 10],
    ],

    'honours' => ['planets' => 'land', 'weapons' => 'military', 'people' => 'population'],

    // Score: 10 for each planet, a fortieth for each million people, and craft by strength (a hundredth of a point for a
    // marine or a strikecraft, a twentieth for a battlecruiser or a frigate), so an armed empire counts for more than a bare
    // one (balance, from a test round)
    'score' => [
        'land' => 10,
        'population' => 0.025,
        'units' => ['soldier' => 0.01, 'fighter' => 0.01, 'station' => 0.015, 'heavy' => 0.05, 'light' => 0.05],
    ],

    // Net worth is what the empire holds, in hundreds of credits: 18 for each planet (about what one costs), a hundredth
    // for each credit in the treasury or the bank, and each craft at its price over a hundred (balance). It is ranked
    // beside the score, and a spy report shows it.
    'networth' => [
        'land' => 18,
        'resources' => ['credits' => 0.01, 'deposits' => 0.01],
        'units' => ['soldier' => 1.4, 'fighter' => 1.9, 'station' => 2.6, 'general' => 3.9, 'carrier' => 7.1, 'heavy' => 9.7,
            'light' => 10, 'mothership' => 5000, 'agent' => 20],
    ],

    // Three titles go out each day (RealmForge 0.3): the top score is worth 5 points, the most planets and the highest net
    // worth 1 each. A tournament round that ranks by points is the server's setting (`rounds.rank_by`).
    'daily_titles' => [
        'paramount' => ['category' => 'score', 'points' => 5],
        'widest' => ['category' => 'land', 'points' => 1],
        'richest' => ['category' => 'networth', 'points' => 1],
    ],

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/sovereign.md's prompts,
    // WebP files in assets/ (the favicon is the logo as a 256 px PNG). Each sits beside the thing's name; a thing
    // with no entry shows its name alone.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'land_types' => ['ore' => 'land-ore.webp', 'tourism' => 'land-tourism.webp', 'petroleum' => 'land-petroleum.webp',
            'food' => 'land-food.webp', 'urban' => 'land-urban.webp', 'education' => 'land-education.webp',
            'research' => 'land-research.webp', 'government' => 'land-government.webp', 'supply' => 'land-supply.webp',
            'antipollution' => 'land-antipollution.webp', 'ruin' => 'land-ruin.webp'],
        'units' => ['soldier' => 'unit-soldier.webp', 'fighter' => 'unit-fighter.webp', 'station' => 'unit-station.webp',
            'general' => 'unit-general.webp', 'carrier' => 'unit-carrier.webp', 'heavy' => 'unit-heavy.webp',
            'light' => 'unit-light.webp', 'mothership' => 'unit-mothership.webp', 'agent' => 'unit-agent.webp'],
        'ops' => ['spy' => 'op-spy.webp', 'treaties' => 'op-treaties.webp', 'insurgents' => 'op-insurgents.webp',
            'dissension' => 'op-dissension.webp', 'demoralize' => 'op-demoralize.webp', 'bribe' => 'op-bribe.webp',
            'bombing' => 'op-bombing.webp', 'hostages' => 'op-hostages.webp', 'scout_pirates' => 'op-scout-pirates.webp'],
        'attack_types' => ['invasion' => 'attack-invasion.webp', 'ambush' => 'attack-ambush.webp', 'hunt' => 'attack-hunt.webp',
            'nova' => 'attack-nova.webp', 'toxin' => 'attack-toxin.webp', 'psionic' => 'attack-psionic.webp'],
        'resources' => ['credits' => 'resource-credits.webp', 'food' => 'resource-food.webp',
            'command' => 'resource-command.webp', 'deposits' => 'resource-deposits.webp',
            'nova_bomb' => 'resource-nova-bomb.webp', 'toxin_bomb' => 'resource-toxin-bomb.webp',
            'psionic_bomb' => 'resource-psionic-bomb.webp'],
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
