<?php

declare(strict_types=1);

/**
 * Ruleset "shires": Shires of Arcady. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (work days, income per head, morale, research, forts, the special
 * attacks' damage, building on free acres) are in src/ShiresRuleset.php.
 *
 * A turn is one day of the shire's month, and a real day is a month of 20 days. The rules and their numbers follow
 * the 1990s door game this remakes, as recorded by playing it and reading its help; every name and line of text is
 * new. Where the original shows no number, the figure is my own balance, marked "balance".
 */

// Troops: the price on the training screen, attack and defence as the original rates them; no upkeep and no food
$troop = static fn(int $price, int $attack, int $defence): array =>
    ['cost' => ['silver' => $price], 'attack' => $attack, 'defence' => $defence];

// Every spy mission takes a day and costs nothing more
$mission = static fn(float $difficulty, array $effect): array =>
    ['family' => 'covert', 'agent' => 'informer', 'difficulty' => $difficulty, 'target' => 'enemy', 'turns' => 1] + $effect;

return [
    'turn_model' => 'DailyTurns',
    // 20 days a month, a month a real day; days left unplayed are played for you. 60 days (three months) of protection.
    'pace' => [
        'turns_per_day' => 20,
        'max_turns' => 20,
        'start_turns' => 20,
        'protection_turns' => 60,
    ],

    // Silver pays for everything; grain feeds the people
    'resources' => [
        'silver' => ['start' => 1000, 'role' => 'money'],
        'grain' => ['start' => 50, 'role' => 'food'],
    ],

    // 100 people, each eating a twentieth of a bushel a day (5 for the shire). Taxes are worked out from the income per
    // head (src/ShiresRuleset.php, `income`); tax_per_person is its starting 5 silver. 3% growth a day at a 15% tax,
    // slower above it (`people` below); each cottage acre houses 5 (balance).
    'population' => [
        'start' => 100,
        'growth' => 0.03,
        'overcrowd_loss' => 0.1,
        'food_per_person' => 0.05,
        'tax_per_person' => 5,
        'tax_rate' => ['min' => 0, 'default' => 15, 'max' => 100],
        'starvation_loss' => 0.1,
        'base_housing' => 0,
    ],

    // One kind of land: acres. Each building stands on one, and only a free acre takes a new one (src/ShiresRuleset.php).
    'land' => [
        'types' => [
            'acres' => ['start' => 100],
        ],
    ],

    // The buildings and their price an acre. Fields yield grain only on a day spent harvesting, mines silver only on a
    // day spent digging (src/ShiresRuleset.php, `workdays`). Markets lift the income per head; keeps guard the shire.
    'buildings' => [
        'cottage' => ['cost' => ['silver' => 150], 'start' => 35, 'housing' => 5],
        'field' => ['cost' => ['silver' => 500], 'start' => 15, 'produces' => ['grain' => 25]],
        'mine' => ['cost' => ['silver' => 1000], 'start' => 5, 'produces' => ['silver' => 50]],
        'market' => ['cost' => ['silver' => 1000], 'start' => 5],
        'keep' => ['cost' => ['silver' => 4000]],
    ],

    // Militia are cheap and even; lancers attack, bowmen defend, trebuchets hit hardest. Informers spy.
    'units' => [
        'militia' => $troop(30, 2, 2) + ['start' => 20],
        'lancer' => $troop(60, 6, 3),
        'bowman' => $troop(60, 3, 6),
        'trebuchet' => $troop(100, 12, 4),
        'informer' => ['role' => 'agent'] + $troop(25, 0, 0),
    ],

    // A day's work: scouting claims up to 10 acres; harvesting and digging set the fields and mines to work; a rally
    // lifts morale; a day of study adds to one of the five kinds of learning (src/ShiresRuleset.php)
    'actions' => [
        'explore' => ['turns' => 1, 'explore' => 10, 'land_type' => 'acres'],
        'harvest' => ['turns' => 1],
        'dig' => ['turns' => 1],
        'rally' => ['turns' => 1],
        'study_fields' => ['turns' => 1],
        'study_mines' => ['turns' => 1],
        'study_housing' => ['turns' => 1],
        'study_trade' => ['turns' => 1],
        'study_arms' => ['turns' => 1],
    ],

    // An assault sends every troop against every troop and takes a tenth of the land; the four special attacks send
    // one kind of troop against one or two, strike 40% harder, and wreck a tenth of some buildings instead
    // (src/ShiresRuleset.php, `damage`). The shares are balance. Each takes two days.
    'attack_types' => [
        'assault' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'land', 'share' => 0.1, 'turns' => 2],
        'raid' => ['attackers' => ['lancer'], 'defenders' => ['militia', 'lancer'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'harry' => ['attackers' => ['bowman'], 'defenders' => ['lancer', 'bowman'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'burn' => ['attackers' => ['militia'], 'defenders' => ['militia'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'bombard' => ['attackers' => ['trebuchet'], 'defenders' => ['bowman', 'trebuchet'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
    ],

    // 3 rounds; no daily limit beyond the two days an attack takes. Hungry troops fight at four fifths (balance).
    //
    // Group attacks (RealmForge 0.6, docs/RULESETS.md#group-attacks): up to five shires of a fellowship pool their troops
    // in one attack of any kind, on a shire or, with nations, on a whole rival fellowship (its strongest shire takes the
    // blow). Each shire pays the two days an attack costs when it joins. The fellowship has four hours to add troops, and
    // the group rides when the time is up or its opener sends it early. A shire keeps seven tenths of its share of the
    // spoils, the price of a safe, joint attack, and the target loses all of what is taken. Balance, not recorded.
    'combat' => [
        'rounds' => 3,
        'luck' => [0.9, 1.1],
        'loss_rate' => 0.05,
        'turns' => 2,
        'morale' => [1.0, 0.8],
        'group' => ['enabled' => true, 'window_minutes' => 240, 'max_members' => 5, 'nations' => true,
            'nation_target' => 'strongest', 'share' => 0.7],
    ],

    // Spy missions: success from informers per acre against the target's. Every share is balance.
    'ops' => [
        'scout' => $mission(0.5, ['effect' => 'reveal']),
        'desert' => $mission(1.0, ['effect' => 'destroy', 'destroys' => 'units', 'keys' => ['militia'], 'share' => 0.05]),
        'dishearten' => $mission(1.0, ['effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.85],
            'minutes' => 1440]),
        'unsettle' => $mission(1.0, ['effect' => 'modifier', 'modifiers' => ['growth' => 0.25, 'income' => 0.9],
            'minutes' => 1440]),
        'granary' => $mission(1.2, ['effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['grain'], 'share' => 0.3]),
        'torch' => $mission(1.2, ['effect' => 'destroy', 'destroys' => 'buildings', 'keys' => ['cottage'], 'share' => 0.05]),
        'hunt' => $mission(1.0, ['effect' => 'destroy', 'destroys' => 'units', 'keys' => ['informer'], 'share' => 0.1]),
    ],

    // A truce has no limit; two fair pacts (5% more taxes, balance), two shield pacts (a fifth of the ally's army
    // defends), three pacts to stand aside. War must be declared before an attack. Treaties bind a day (balance).
    'treaties' => [
        'truce' => ['limit' => null, 'binding_hours' => 24, 'peace' => true],
        'fairs' => ['limit' => 2, 'binding_hours' => 24, 'peace' => true, 'modifiers' => ['income' => 1.05]],
        'shield' => ['limit' => 2, 'binding_hours' => 24, 'peace' => true, 'defend' => 0.2],
        'aside' => ['limit' => 3, 'binding_hours' => 24, 'peace' => true],
    ],

    // A fellowship is a nation: its members elect a warden for a week at a time (the word is the language's `term.leader`),
    // may call a vote of no confidence when half of them agree, and the warden sets the fellowship's wars and pacts with
    // other fellowships, which hold for every member. Playing between servers, each server a nation, is not built yet.
    'diplomacy' => [
        'require_war' => true,
        'nations' => ['enabled' => true, 'election' => 'vote', 'term_hours' => 168, 'vote_hours' => 24, 'win' => 'plurality',
            'tie' => 'incumbent', 'no_confidence' => 0.5, 'relations' => true],
    ],

    // Deals between shires wait two days for an answer, with no fee (balance)
    'trade' => [
        'fee' => 0,
        'deal_hours' => 48,
        'max_deals' => 5,
    ],

    // Only hunger troubles the shire: a famine day leaves it hungry until it eats again
    'unrest' => ['levels' => ['fed', 'hungry']],

    // Rules of the shire's own (src/ShiresRuleset.php).
    //
    // workdays: fields yield only on harvest days, mines only on digging days
    'workdays' => ['production.grain' => 'harvest', 'production.silver' => 'dig'],
    // income per head: starts at 5 silver and moves 3% of the way each day toward a ceiling of 4.5 silver plus 30 for
    // each market per person (6 at the start), raised by trade learning. Fitted to the original's 5.08 after 3 days.
    'income' => ['start' => 5.0, 'base' => 4.5, 'per_market' => 30, 'pull' => 0.03, 'market' => 'market'],
    // growth: each point of tax above 15% slows it by 4% of itself, each point below speeds it (balance)
    'people' => ['tax_par' => 15, 'tax_drag' => 0.04],
    // morale: 100% at the start, 1% back a day and 5% more on a rally day; it multiplies attack and defence
    'morale' => ['start' => 100, 'daily' => 1, 'rally' => 5, 'max' => 100, 'action' => 'rally'],
    // learning: each day of study is a point, worth 1% up to 50% (balance). Fields and mines yield more, cottages
    // house more, the income ceiling rises, and troops cost less.
    'research' => [
        'actions' => ['study_fields' => 'fields', 'study_mines' => 'mines', 'study_housing' => 'housing',
            'study_trade' => 'trade', 'study_arms' => 'arms'],
        'per_point' => 0.01,
        'max' => 0.5,
    ],
    // keeps: defence rises 5 times the share of acres under keeps, up to half again, but only against an assault
    'forts' => ['building' => 'keep', 'per_share' => 5, 'max' => 0.5, 'against' => ['assault']],
    // what the special attacks wreck: raids markets and mines, harrying markets and cottages, burning cottages,
    // bombarding keeps. An assault wrecks the same share of every building on the land it takes.
    'damage' => [
        'raid' => ['market', 'mine'],
        'harry' => ['market', 'cottage'],
        'burn' => ['cottage'],
        'bombard' => ['keep'],
    ],
    // a day left unplayed harvests when the grain won't last a day, and digs otherwise
    'idle' => ['harvest' => 'harvest', 'otherwise' => 'dig', 'days' => 1],

    // A lord may abdicate and take up a new shire at once, once a round; a shire nobody has played for 7 days is
    // cleared from the round.
    'defeat' => [
        'abdicate' => 'dead',
        'restart' => ['allowed' => true],
        'idle_days' => 7,
        'idle_action' => 'delete',
    ],

    // Computer lords (RealmForge 0.6, docs/RULESETS.md#computer-players). The strategy cannot read what the shire's class
    // does with a harvest, a dig, a rally or a day of study, so each hint says what that day is worth in plain turns. Harvest
    // and study must be high: below about 4 exploring outscores them. They build fields and cottages first and train
    // militia and bowmen before the dearer troops. The engine's strategy declares the war this game requires
    // (diplomacy.require_war) before an attack, and trains and casts with the informers the ops name.
    'computer' => [
        'build_order' => ['field', 'cottage', 'market', 'mine', 'keep'],
        'names' => [
            'players' => ['Edda', 'Hobb', 'Maud', 'Tuck', 'Wynne', 'Alder', 'Bramble', 'Perrin', 'Rowan', 'Tansy'],
            'empires' => ['Applewick', 'Millbrook Shire', 'Thistledown', 'Barley Cross', 'Hollyhock Green', 'Larkspur Dale',
                'Dunmere', 'Willowby', 'Cloverfield'],
        ],
        'unit_order' => ['militia', 'bowman', 'lancer'],
        'actions' => [
            'harvest' => ['weight' => 9],
            'dig' => ['weight' => 6],
            'rally' => ['weight' => 4],
            'study_fields' => ['weight' => 6],
            'study_trade' => ['weight' => 6],
            'study_mines' => ['weight' => 5],
            'study_housing' => ['weight' => 5],
            'study_arms' => ['weight' => 5],
        ],
    ],

    'honours' => ['acres' => 'land', 'armies' => 'military', 'folk' => 'population'],

    // Worth: 10 an acre, 1 a person, the buildings by a hundredth of their price, troops by a hundredth of theirs and
    // silver by a thousandth (the original counts silver low)
    'score' => [
        'land' => 10,
        'population' => 1,
        'buildings' => ['cottage' => 1.5, 'field' => 5, 'mine' => 10, 'market' => 10, 'keep' => 40],
        'units' => ['militia' => 0.3, 'lancer' => 0.6, 'bowman' => 0.6, 'trebuchet' => 1],
        'resources' => ['silver' => 0.001],
    ],

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes): every theme uses the humanist font; players pick one
    // on the Preferences page. Meadow (cream and meadow green) is the default; Hearthside is dark loam and spring green.
    'default_theme' => 'meadow',
    'theme' => ['font' => 'humanist'],
    'themes' => [
        'meadow' => ['colors' => ['bg' => '#f3f0e3', 'panel' => '#fcfaf2', 'line' => '#d3ccb2', 'text' => '#2a2a1e',
            'muted' => '#6b6750', 'accent' => '#4f7a2e', 'ok' => '#3d7a35', 'bad' => '#a8392a', 'warn' => '#8f6a10']],
        'hearthside' => ['colors' => ['bg' => '#1a1a12', 'panel' => '#26261b', 'line' => '#43412e', 'text' => '#ece7d2',
            'muted' => '#aaa48a', 'accent' => '#a9c96a', 'ok' => '#8fcf7a', 'bad' => '#e27a62', 'warn' => '#e3bd5c']],
    ],

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/shires.md's prompts,
    // WebP files in assets/. Each sits beside the thing's name; a thing with no entry shows its name alone.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'land_types' => ['acres' => 'land-acres.webp'],
        'buildings' => ['cottage' => 'building-cottage.webp', 'field' => 'building-field.webp',
            'mine' => 'building-mine.webp', 'market' => 'building-market.webp', 'keep' => 'building-keep.webp'],
        'units' => ['militia' => 'unit-militia.webp', 'lancer' => 'unit-lancer.webp', 'bowman' => 'unit-bowman.webp',
            'trebuchet' => 'unit-trebuchet.webp', 'informer' => 'unit-informer.webp'],
        'ops' => ['scout' => 'op-scout.webp', 'desert' => 'op-desert.webp', 'dishearten' => 'op-dishearten.webp',
            'unsettle' => 'op-unsettle.webp', 'granary' => 'op-granary.webp', 'torch' => 'op-torch.webp',
            'hunt' => 'op-hunt.webp'],
        'attack_types' => ['assault' => 'attack-assault.webp', 'raid' => 'attack-raid.webp',
            'harry' => 'attack-harry.webp', 'burn' => 'attack-burn.webp', 'bombard' => 'attack-bombard.webp'],
        'resources' => ['silver' => 'resource-silver.webp', 'grain' => 'resource-grain.webp'],
    ],
];
