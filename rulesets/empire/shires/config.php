<?php

declare(strict_types=1);

/**
 * Ruleset "shires": Shires of Arcady. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (work days, income per head, what morale and learning do, the keeps,
 * the special attacks' damage, how far a mission reaches, the fair-day pact, building on free acres) are in
 * src/ShiresRuleset.php.
 *
 * A turn is one day of the shire's month, and a real day is a month of 20 days. The rules and their numbers follow
 * the 1990s door game this remakes, as recorded by playing it and reading its help; every name and line of text is
 * new. Where the original shows no number, the figure is my own balance, marked "balance".
 */

// Troops: the price on the training screen, attack and defence as the original rates them; they eat no food. The original
// charges nothing to keep them. Here every troop draws a silver wage each day, a seventy-fifth of its price
// (militia 0.4, lancers and bowmen 0.8, trebuchets 1.33, informers 0.33): my balance, so that a big army costs something.
$troop = static fn(int $price, int $attack, int $defence): array =>
    ['cost' => ['silver' => $price], 'upkeep' => ['silver' => round($price / 75, 2)], 'attack' => $attack, 'defence' => $defence];

// Every spy mission takes a day and costs nothing more
$mission = static fn(float $difficulty, array $effect): array =>
    ['family' => 'covert', 'agent' => 'informer', 'difficulty' => $difficulty, 'target' => 'enemy', 'turns' => 1] + $effect;

// A day of study brings five points of one kind of learning, each worth a fifth of a percent (`research` below). Five, so that
// the scholars' pact, which passes on a fifth of what a partner gains, always has a whole point to hand over.
$study = static fn(string $learning): array => ['turns' => 1, 'kind' => 'learning', 'gives' => [$learning => 5]];

// What a shire is worth: 10 an acre, 1 a person, buildings and troops by a hundredth of their price, and silver by a
// thousandth (the original counts silver low). It is the score, which the shire roll calls Worth.
$worth = [
    'land' => 10,
    'population' => 1,
    'buildings' => ['cottage' => 1.5, 'field' => 5, 'mine' => 10, 'market' => 10, 'keep' => 40],
    'units' => ['militia' => 0.3, 'lancer' => 0.6, 'bowman' => 0.6, 'trebuchet' => 1],
    'resources' => ['silver' => 0.001],
];

return [
    'turn_model' => 'DailyTurns',
    // 20 days a month, a month a real day; days left unplayed are played for you. 60 days (three months) of protection.
    'pace' => [
        'turns_per_day' => 20,
        'max_turns' => 20,
        'start_turns' => 20,
        'protection_turns' => 60,
    ],

    // Silver pays for everything; grain feeds the people. The five kinds of learning are stores of points: that puts them
    // among the shire's stores on the status page and lets the scholars' pact pass a share of them on. They stay off the
    // markets and out of trade deals (`research` below, and src/ShiresRuleset.php).
    'resources' => [
        'silver' => ['start' => 1000, 'role' => 'money'],
        'grain' => ['start' => 50, 'role' => 'food'],
        'husbandry' => ['start' => 0, 'trade' => false],
        'mining' => ['start' => 0, 'trade' => false],
        'building' => ['start' => 0, 'trade' => false],
        'commerce' => ['start' => 0, 'trade' => false],
        'armoury' => ['start' => 0, 'trade' => false],
    ],

    // Morale and the income per head, shown on the status page with the shire's other figures. Morale is out of 100 and
    // comes back a point a day; a day spent rousing the folk lifts it five more (`actions` below). The income per head is
    // worked out each day (src/ShiresRuleset.php, `income`) and starts at 5 silver.
    'meters' => [
        'morale' => ['start' => 100, 'toward' => 100, 'drift' => 1],
        'income' => ['start' => 5],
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

    // A day's work: scouting claims up to 10 acres; harvesting and digging set the fields and mines to work
    // (src/ShiresRuleset.php, `workdays`); rousing the folk lifts morale five points, on top of the one it gains anyway.
    'actions' => [
        'explore' => ['turns' => 1, 'explore' => 10, 'land_type' => 'acres'],
        'harvest' => ['turns' => 1],
        'dig' => ['turns' => 1],
        'rally' => ['turns' => 1, 'meters' => ['morale' => 5]],
    ],

    // A day of study brings five points to one kind of learning. Study is the shire's own action, and tagged `learning` so that
    // a scholars' pact (`treaties` below) hands a share of the points to the partner. A shire at the top of a kind of
    // learning has nothing more to learn there (src/ShiresRuleset.php, `research`).
    'ruleset_actions' => [
        'study_fields' => $study('husbandry'),
        'study_mines' => $study('mining'),
        'study_housing' => $study('building'),
        'study_trade' => $study('commerce'),
        'study_arms' => $study('armoury'),
    ],

    // Building, training (informers too, unlike the original, where they're free), each trade deal and each pact
    // offered or answered take a day. Declaring war has no setting yet (docs/ENGINE_CHANGES.md).
    'management' => ['build' => 1, 'train' => 1, 'trade' => 1, 'treaty' => 1],

    // A new shire is kept out of trade as well as out of war while it is protected
    'protection' => ['blocks' => ['attack', 'ops', 'trade', 'market']],

    // Tearing a building down (the engine's own action) frees its acre and gives nothing back
    'construction' => ['refund' => 0],

    // An assault sends every troop against every troop and takes a twentieth of the land; the four special attacks send
    // one kind of troop against one or two, strike 40% harder, and wreck a tenth of some buildings instead
    // (src/ShiresRuleset.php, `damage`). The shares are balance. An assault took a tenth until a test round showed what that
    // does: the computer lords won nearly every assault and a few shires were ground down to a few dozen acres and never got
    // up again, so it now takes half as much. Each takes two days.
    'attack_types' => [
        'assault' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'land', 'share' => 0.05, 'turns' => 2],
        'raid' => ['attackers' => ['lancer'], 'defenders' => ['militia', 'lancer'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'harry' => ['attackers' => ['bowman'], 'defenders' => ['lancer', 'bowman'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'burn' => ['attackers' => ['militia'], 'defenders' => ['militia'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
        'bombard' => ['attackers' => ['trebuchet'], 'defenders' => ['bowman', 'trebuchet'], 'bonus' => 1.4,
            'takes' => 'buildings', 'share' => 0.1, 'turns' => 2],
    ],

    // 3 rounds. The original sets no limit beyond the two days an attack takes; here a shire can be hit twice in a day, and
    // a second blow from the same attacker that day takes half as much (`max_hits`, `repeat_gain`: balance, which the
    // test round called for, so that a shire that has been beaten has room to build again). Hungry troops fight at four
    // fifths (balance).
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
        'max_hits' => 2,
        'repeat_gain' => 0.5,
        'morale' => [1.0, 0.8],
        'group' => ['enabled' => true, 'window_minutes' => 240, 'max_members' => 5, 'nations' => true,
            'nation_target' => 'strongest', 'share' => 0.7],
    ],

    // Spy missions: success from informers per acre against the target's, and a won mission lands harder the more your
    // informers outnumber theirs (`missions` below). Every share is balance. Inciting a revolt drafts 20 of your own folk,
    // who are lost whether it works or not, and the revolt kills a twentieth of the target's people.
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
        'incite' => $mission(1.2, ['effect' => 'destroy', 'destroys' => 'population', 'share' => 0.05,
            'cost' => ['population' => 20]]),
    ],

    // A truce has no limit; two fair pacts (5% more taxes, and up to 5% more again with a partner twice your size), two
    // scholars' pacts (each side gets a fifth of what the other learns), two shield pacts (a fifth of the ally's army
    // defends), three pacts to stand aside (which also keep the other side's shield allies out of a quarrel with you). War
    // must be declared before an attack. Treaties bind a day. The shares are balance.
    'treaties' => [
        'truce' => ['limit' => null, 'binding_hours' => 24, 'peace' => true],
        'fairs' => ['limit' => 2, 'binding_hours' => 24, 'peace' => true, 'modifiers' => ['income' => 1.05]],
        'scholars' => ['limit' => 2, 'binding_hours' => 24, 'peace' => true, 'shares' => ['learning' => 0.2]],
        'shield' => ['limit' => 2, 'binding_hours' => 24, 'peace' => true, 'defend' => 0.2],
        'aside' => ['limit' => 3, 'binding_hours' => 24, 'peace' => true, 'blocks_defend' => true],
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

    // The grain market, shared by every shire in the round (RealmForge's world market; balance, the original has none). It
    // gives silver a use besides building and training: a lord with a good harvest sells the surplus, and one whose stores
    // run low buys grain rather than lose folk to a famine. A bushel costs 3 silver when the market is full and more as its
    // stock runs down (scarcity 1: twice as much when empty), and the market pays half that price for one, so a bushel
    // bought and sold straight back loses half its silver. The market opens with 60,000 bushels, holds at most 300,000
    // and gains 25,000 more each real day. It stays closed to a shire under protection (`protection` above). The wage
    // on the troops (`units` above) is the other new sink. A round of six computer lords left about half as much silver
    // unspent with the two than without, with the grain price at 3 and the wage a seventy-fifth of the troop's price;
    // a dearer wage (a fiftieth) cut it a little more but squeezed the best and worst scores closer together.
    'market' => [
        'grain' => ['price' => 3, 'stock' => 60000, 'max_stock' => 300000, 'refill_per_day' => 25000, 'scarcity' => 1,
            'sell_share' => 0.5],
    ],

    // Hunger troubles the shire: a famine day leaves it hungry until it eats again. So does a day the wages go unpaid, which
    // takes a shire with far more troops than folk to pay taxes (a wage is a small part of a day's taxes).
    'unrest' => ['levels' => ['fed', 'hungry']],

    // Rules of the shire's own (src/ShiresRuleset.php).
    //
    // workdays: fields yield only on harvest days, mines only on digging days
    'workdays' => ['production.grain' => 'harvest', 'production.silver' => 'dig'],
    // income per head: kept in the `income` meter, which starts at 5 silver and moves 3% of the way each day toward a
    // ceiling of 4.5 silver plus 30 for each market per person (6 at the start), raised by learning in commerce. Fitted to
    // the original's 5.08 after 3 days.
    'income' => ['meter' => 'income', 'base' => 4.5, 'per_market' => 30, 'pull' => 0.03, 'market' => 'market'],
    // growth: each point of tax above 15% slows it by 4% of itself, each point below speeds it (balance)
    'people' => ['tax_par' => 15, 'tax_drag' => 0.04],
    // morale: the `morale` meter, out of 100; it multiplies attack and defence
    'morale' => ['meter' => 'morale'],
    // learning: a day of study is five points of one kind (the `study_*` actions), each worth a fifth of a percent up to 50%,
    // which is 250 points (balance). Husbandry lifts the harvest, mining the mines, building the room in cottages, commerce
    // the income ceiling, and the armoury cuts the price of troops. Each action names the store its points go to.
    'research' => [
        'actions' => ['study_fields' => 'husbandry', 'study_mines' => 'mining', 'study_housing' => 'building',
            'study_trade' => 'commerce', 'study_arms' => 'armoury'],
        'per_point' => 0.002,
        'max' => 0.5,
    ],
    // keeps: defence rises 5 times the share of acres under keeps, up to half again, but only against an assault. Bowmen
    // and trebuchets, who man the walls, gain half as much again from the same keeps (balance).
    'forts' => ['building' => 'keep', 'per_share' => 5, 'max' => 0.5, 'against' => ['assault'],
        'most' => ['units' => ['bowman', 'trebuchet'], 'times' => 1.5]],
    // a mission that wins lands as hard as if it were made several times over: as many times as your informers per acre
    // outnumber the target's, from once up to 3 times (a shire with no informers takes the full 3); a revolt, dismay and the
    // rest all grow this way, a scouting does not (balance)
    'missions' => ['cap' => 3.0, 'ops' => ['desert', 'dishearten', 'unsettle', 'granary', 'torch', 'hunt', 'incite']],
    // the fair-day pact is worth more the bigger your partner: its 5% bonus on taxes is multiplied again by 1 plus `per_size`
    // for each whole measure of your land that the partner has beyond yours (a partner twice your size adds 0.05), up to 1
    // plus `max`; a partner no bigger than you leaves it at 5% (balance)
    'fair_day' => ['treaty' => 'fairs', 'modifier' => 'income', 'per_size' => 0.05, 'max' => 0.05],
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
    // the same choice as the computer lords read it (`computer` below): the harvest while the grain is under 2,000 bushels, digging
    // otherwise. The game itself plays an unplayed day by `idle`; this only tells a lord when the grain is short enough to be
    // worth a day of harvest, and (balance) it is a stock that fits a shire of a few thousand folk.
    'autoplay' => [['action' => 'harvest', 'below' => ['grain' => 2000]], ['action' => 'dig']],

    // A lord may abdicate and take up a new shire at once, once a round; a shire nobody has played for 7 days is
    // cleared from the round.
    'defeat' => [
        'abdicate' => 'dead',
        'restart' => ['allowed' => true],
        'idle_days' => 7,
        'idle_action' => 'delete',
    ],

    // Computer lords (RealmForge 0.6, docs/RULESETS.md#computer-players). The strategy cannot read what the shire's class
    // does with a harvest, a dig, a rally or a day of study, so each hint says what that day is worth in plain turns. A lord
    // always plays the day that scores most, so the weights are set against each other: with the grain under the `autoplay`
    // line the harvest (7, which the line lifts by half) beats everything, and with the grain in hand digging (4, lifted
    // the same way) and the harvest (7) both fall behind scouting for land (1.3 times its own worth). A lord then scouts
    // most days, harvests when the stores run low, and never piles up grain, which the old harvest weight of 9 did: it
    // beat everything, so lords spent four days in five harvesting, built a field on most acres, and left the land alone.
    // Harvest low (5) had the opposite fault: a growing shire ran out of grain on its first day and its folk starved
    // down to a handful. They build cottages first, then fields (too few and a lord spends every day harvesting), and train
    // militia and bowmen before the dearer troops. The engine's strategy declares the war this game requires
    // (diplomacy.require_war) before an attack, and trains and casts with the informers the ops name.
    'computer' => [
        'build_order' => ['cottage', 'field', 'mine', 'market', 'keep'],
        'names' => [
            'players' => ['Edda', 'Hobb', 'Maud', 'Tuck', 'Wynne', 'Alder', 'Bramble', 'Perrin', 'Rowan', 'Tansy'],
            'empires' => ['Applewick', 'Millbrook Shire', 'Thistledown', 'Barley Cross', 'Hollyhock Green', 'Larkspur Dale',
                'Dunmere', 'Willowby', 'Cloverfield'],
        ],
        'unit_order' => ['militia', 'bowman', 'lancer'],
        'actions' => [
            'explore' => ['weight' => 1.3],
            'harvest' => ['weight' => 7],
            'dig' => ['weight' => 4],
            'rally' => ['weight' => 4],
            'study_fields' => ['weight' => 6],
            'study_trade' => ['weight' => 6],
            'study_mines' => ['weight' => 5],
            'study_housing' => ['weight' => 5],
            'study_arms' => ['weight' => 5],
        ],
    ],

    'honours' => ['acres' => 'land', 'armies' => 'military', 'folk' => 'population'],

    // The score is the shire's worth (see $worth above), and the shire roll names it Worth. There is no separate net
    // worth, which would only repeat it; worth for each acre is a column of its own (src/ShiresRuleset.php,
    // `rankingColumns`), beside the land.
    'score' => $worth,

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
    // WebP files in assets/ (the favicon is the logo as a 256 px PNG). Each sits beside the thing's name; a thing
    // with no entry shows its name alone.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'land_types' => ['acres' => 'land-acres.webp'],
        'buildings' => ['cottage' => 'building-cottage.webp', 'field' => 'building-field.webp',
            'mine' => 'building-mine.webp', 'market' => 'building-market.webp', 'keep' => 'building-keep.webp'],
        'units' => ['militia' => 'unit-militia.webp', 'lancer' => 'unit-lancer.webp', 'bowman' => 'unit-bowman.webp',
            'trebuchet' => 'unit-trebuchet.webp', 'informer' => 'unit-informer.webp'],
        'ops' => ['scout' => 'op-scout.webp', 'desert' => 'op-desert.webp', 'dishearten' => 'op-dishearten.webp',
            'unsettle' => 'op-unsettle.webp', 'granary' => 'op-granary.webp', 'torch' => 'op-torch.webp',
            'hunt' => 'op-hunt.webp', 'incite' => 'op-incite.webp'],
        'attack_types' => ['assault' => 'attack-assault.webp', 'raid' => 'attack-raid.webp',
            'harry' => 'attack-harry.webp', 'burn' => 'attack-burn.webp', 'bombard' => 'attack-bombard.webp'],
        'resources' => ['silver' => 'resource-silver.webp', 'grain' => 'resource-grain.webp',
            'husbandry' => 'resource-husbandry.webp', 'mining' => 'resource-mining.webp',
            'building' => 'resource-building.webp', 'commerce' => 'resource-commerce.webp',
            'armoury' => 'resource-armoury.webp'],
    ],
];
