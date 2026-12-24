<?php

declare(strict_types=1);

/**
 * Ruleset "cornerkings": Corner Kings. Its identity (key, name, tagline, family, version, class) is in ruleset.json; this
 * file holds every game number (RealmForge's docs/RULESETS.md and docs/REALMFORGE_PLAN.md). The engine's sections set the
 * pace (an evening of minutes), the stores, the actions and what ends a vendor's game or the round; the `corner` section,
 * checked by CornerKingsRuleset, holds every price and chance of the vendors' own rules. The numbers are this game's own.
 */
return [
    // DailyTurns, ContinuousWithActions or WorldCalendar (RealmForge's docs/REALMFORGE_PLAN.md#turn-models)
    'turn_model' => 'DailyTurns',

    // An evening of 540 minutes (1 PM to 10 PM in the story), nothing kept overnight and no economy tick: the night's
    // business runs once, at the refill hour, in the nightly run.
    'pace' => [
        'turns_per_day' => 540,
        'max_turns' => 540,
        'start_turns' => 540,
        'protection_turns' => 0,
        'clock' => ['refill_hour' => 6, 'bank' => false, 'tick' => false, 'unit' => 'minutes', 'shows_from' => 780],
    ],
    'nightly' => ['hour' => 6],

    'resources' => [
        'cash' => ['start' => 1000, 'role' => 'money'],
        // health permits are never traded, only bought
        'permits' => ['start' => 0, 'trade' => false],
    ],

    // the real score is a vendor's worth (CornerKingsRuleset::score(): cash, the cooks' daily value and what went into the stand and style); this weight is cash alone
    'score' => ['resources' => ['cash' => 1]],

    // Every action costs minutes. Prices and chances are in `corner` below, except the bribe's deposit, which the engine
    // takes when the order is given (it must equal corner.bribe.max; the inspector's change comes back overnight).
    'ruleset_actions' => [
        'stand' => ['params' => ['amount'], 'max_amount' => 99, 'turns' => 75],
        'style' => ['turns' => 20],
        'permits' => ['params' => ['amount'], 'turns' => 25],
        'hire' => ['turns' => [40, 50]],
        'release' => ['params' => ['item'], 'items' => [
            'cook_1', 'cook_2', 'cook_3', 'cook_4', 'cook_5', 'cook_6', 'cook_7', 'cook_8', 'cook_9', 'cook_10',
            'cook_11', 'cook_12', 'cook_13', 'cook_14', 'cook_15', 'cook_16', 'cook_17', 'cook_18', 'cook_19', 'cook_20',
        ], 'turns' => 10],
        'theft' => ['params' => ['target'], 'turns' => 35],
        'poach' => ['params' => ['target'], 'turns' => [40, 50]],
        'bribe' => ['params' => ['target', 'item'], 'items' => [
            'cook_1', 'cook_2', 'cook_3', 'cook_4', 'cook_5', 'cook_6', 'cook_7', 'cook_8', 'cook_9', 'cook_10',
            'cook_11', 'cook_12', 'cook_13', 'cook_14', 'cook_15', 'cook_16', 'cook_17', 'cook_18', 'cook_19', 'cook_20',
        ], 'turns' => 30, 'cost' => ['cash' => 1500], 'queue' => 'nightly'],
        'police' => ['params' => ['target'], 'turns' => 40],
        'sabotage' => ['params' => ['target'], 'turns' => 65],
        'lookup' => ['params' => ['target'], 'turns' => 5],
        'dine' => ['turns' => 30],
    ],

    // A vendor with under the price of the cheapest stand, no stand and no cooks is out of business
    // (CornerKingsRuleset::defeated(), reason `broke`), and may start again once, with protection. An idle vendor
    // is deleted after two weeks.
    'defeat' => [
        'restart' => ['allowed' => true, 'max' => 1, 'protection' => true],
        'idle_days' => 14,
        'idle_action' => 'delete',
    ],

    // The round ends on the 28th of a month, at least 14 days after it starts, or when a vendor buys the diner.
    'round' => ['ends_on_day' => 28, 'min_days' => 14],

    // The casino (RealmForge 0.5's module API 2; the module is modules/empire/casino in the add-ons): six games of chance paid
    // in cash. Every game costs 5 turns, which on this game's clock are 5 minutes (the moves after a game's first cost none),
    // and the top bet is 2.5% of the vendor's cash, rounded down, so a vendor with under 40 cash cannot bet at all. There is
    // no limit on games a day: the minutes are the limit. The casino pays only in cash, so `allow` is left out.
    'modules' => [
        'casino' => ['resource' => 'cash', 'max_stake_share' => 0.025, 'turns' => 5],
    ],

    // Computer vendors (RealmForge 0.6, docs/RULESETS.md#computer-players). src/CornerKingsStrategy.php plays every action of
    // the game with a vendor's judgment, from the vendor's own state (its street, style, cooks and the day's hires) and the
    // rankings' cooks: stands, permits for every cook, style items, hiring and poaching, and, as the personality likes, the
    // pickpocket, the police tip, sabotage and the inspector's bribe. It never buys the diner, since that ends the round,
    // and never lets a cook go, since a cook costs nothing and only the diner needs her gone.
    // The hints below are for the engine's own strategy, which plays the actions blind and takes over if the class cannot be
    // loaded: each says what an action is worth, rival actions go only to a rival, and the two it must never play stay out.
    // The bribe has no hint: it needs the number of a rival's cook, which the engine's strategy cannot choose.
    'computer' => [
        'strategy' => 'CornerKingsStrategy',
        'names' => [
            'players' => ['Tamale', 'Paprika', 'Noodle', 'Skewer', 'Griddle', 'Cumin', 'Dumpling', 'Sizzle', 'Fennel', 'Chili'],
            'empires' => ['Rosa Taco Cart', 'The Hungry Mile', 'Salt and Smoke', 'Corner Dumplings', 'Lantern Noodles',
                'Fennel Street Grill', 'Midnight Skewers', 'Pepper and Pearl', 'The Sizzling Curb'],
        ],
        'actions' => [
            'dine' => ['never' => true],
            'release' => ['never' => true],
            'stand' => ['weight' => 4],
            'style' => ['weight' => 3],
            'permits' => ['weight' => 2],
            'hire' => ['weight' => 4],
            'lookup' => ['target' => 'rival', 'weight' => 0.2],
            'theft' => ['target' => 'rival', 'weight' => 2],
            'poach' => ['target' => 'rival', 'weight' => 2],
            'police' => ['target' => 'rival', 'weight' => 2],
            'sabotage' => ['target' => 'rival', 'weight' => 1.5],
        ],
    ],

    // The game's own web paths (RealmForge 0.6, docs/RULESETS.md#paths): the vendor's pages live on the cart, street work
    // out on the street, and notes between vendors under /notes. The old /empire and /messages paths redirect.
    'paths' => [
        'empire' => 'cart',
        'empire/actions' => 'cart/street',
        'empire/new' => 'cart/open',
        'empire/abdicate' => 'cart/pack-up',
        'messages' => 'notes',
    ],

    // The rankings show cooks and a vendor's worth; a street has no land or population to rank by.
    'rankings' => ['hide' => ['land', 'population']],

    // A street-food city has no alliances and no aid; vendors may write to each other.
    'diplomacy' => ['alliances' => false, 'aid' => false],
    'messages' => ['players' => true],

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes): every theme uses the humanist font; players pick one
    // on the Preferences page. Lantern (dusk indigo and lamp amber) is the default; Daylight is cream and chili red.
    'theme' => ['font' => 'humanist'],
    'themes' => [
        'lantern' => ['colors' => ['bg' => '#1d1a2e', 'panel' => '#2a2540', 'line' => '#433b62', 'text' => '#f5ead6',
            'muted' => '#b4abc9', 'accent' => '#f2a93b', 'ok' => '#8fd4b4', 'bad' => '#ef6b57', 'warn' => '#f0c35a']],
        'daylight' => ['colors' => ['bg' => '#f5ead6', 'panel' => '#fffaf0', 'line' => '#dccdb0', 'text' => '#2a2540',
            'muted' => '#6e6585', 'accent' => '#c8402f', 'ok' => '#2f7d5b', 'bad' => '#b3261e', 'warn' => '#9a6200']],
    ],
    'default_theme' => 'lantern',

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/cornerkings.md's
    // prompts, in assets/. Each sits beside the thing's name; the favicon is the logo as a 256 px PNG.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'resources' => ['cash' => 'resource-cash.webp', 'permits' => 'resource-permits.webp'],
    ],

    // The vendors' own rules: every price, chance and roll.
    'corner' => [
        // a stand at street n costs price x n squared; a new one sells the old back for the `refund` share of its price
        'stand' => ['price' => 60, 'streets' => 99, 'refund' => 0.5, 'avenue' => 'Main'],
        // style item n costs price x n squared; the vendor owns item `start` to begin with; items are named in lang as style.<key>
        // The nine items a vendor buys come to 768,000 together, about two weeks of a full stable's takings (a night brings in
        // roughly 55,000 with twenty cooks), so the last item and the diner sit within reach of a long round.
        'style' => [
            'price' => 2000,
            'start' => 1,
            'items' => ['apron', 'neckerchief', 'paper_hat', 'cooks_cap', 'checked_trousers', 'embroidered_apron', 'clogs',
                'double_breasted_jacket', 'silk_scarf', 'gold_chefs_coat'],
        ],
        'permits' => ['price' => 12],
        // cooks: the most a vendor may have, the most hires a game day, the rate and hours a new cook asks, how far a
        // rate drifts a night (a share of itself, either way) and the bounds it stays within
        'cooks' => [
            'max' => 20,
            'hires_a_day' => 4,
            'rate' => [300, 420],
            'hours' => [8, 10],
            'drift' => 0.04,
            'rate_bounds' => [250, 480],
            'names' => ['Rosa', 'Ines', 'Marco', 'Tilda', 'Basil', 'Greta', 'Omar', 'Lucia', 'Dmitri', 'Nadia', 'Felix', 'Priya',
                'Hugo', 'Mabel', 'Tomas', 'Yara', 'Ivor', 'Celia', 'Bruno', 'Aiko', 'Gus', 'Odette', 'Raj', 'Wanda',
                'Enzo', 'Maeve', 'Kofi', 'Sasha', 'Leona', 'Pablo', 'Edda', 'Jonas', 'Mina', 'Cyrus', 'Dolores', 'Arlo',
                'Pearl', 'Stavros', 'Noor', 'Clyde'],
        ],
        // the chance a cook joins: base + style x (items owned / items) + street x (street / streets), at most `max`
        'join' => ['base' => 0.15, 'style' => 0.5, 'street' => 0.35, 'max' => 0.95],
        // overnight: each cook earns hours x asking rate x a roll of `earn`, plus (with a stand) an `odd_jobs` sum
        'night' => ['earn' => [0.40, 0.85], 'odd_jobs' => [700, 900]],
        // theft: `take` of the time the thief takes `share` of the cash, `nothing` finds nothing, `noticed` is chased
        // off; the rest are caught and lose all their own cash
        'theft' => ['take' => 0.40, 'nothing' => 0.25, 'noticed' => 0.25, 'share' => [0.05, 0.15]],
        // poaching: base + style x (style difference / items) + street x (street difference / streets), within min and max. Hires
        // stop at four a day and poaching does not, so at about a third between equals it is the dear way to a cook, not a rival to hiring
        'poach' => ['base' => 0.3, 'style' => 0.4, 'street' => 0.2, 'min' => 0.05, 'max' => 0.8],
        // the inspector's bribe is rolled between min and max; `max` is the deposit taken when the order is given. It closes
        // only a cook a health permit does not cover, so it fails against a vendor that bought a permit for every cook
        'bribe' => ['min' => 150, 'max' => 1500],
        // a police tip: `chance` of a fine of `fine` of the target's cash, at least `least`, never more than it has
        'police' => ['chance' => 0.55, 'fine' => 0.08, 'least' => 100],
        // sabotage: `works` of the time the stand is lost and business is poor (income x `poor`) for `hours` hours;
        // `fizzles` of the time nothing happens; the rest backfire and cost the saboteur a style item
        'sabotage' => ['works' => 0.50, 'fizzles' => 0.35, 'poor' => 0.5, 'hours' => 72],
        // buying the diner: its price (it also needs the last style item and no cooks). With the ten style items (768,000) it
        // takes about 1.8 million in all, which a strong vendor with a full stable has only in the last week of a long round
        'diner' => ['price' => 1000000],
        // a vendor with cash under this, no stand and no cooks is out of business
        'broke' => ['cash' => 60],
    ],
];
