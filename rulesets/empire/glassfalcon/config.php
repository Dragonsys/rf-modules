<?php

declare(strict_types=1);

/**
 * Ruleset "glassfalcon": The Glass Falcon. Its identity (key, name, tagline, family, version) is in ruleset.json; this
 * file holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php).
 * Its wording is in lang/en.php; its rules of its own (the labour force, approval, research, storage, training) are in
 * src/FalconRuleset.php, with their numbers in the sections after the engine's.
 *
 * A turn is one month of the county, and a real day is a year of eight months. The rules and their proportions follow
 * the 1990s door game this remakes, as recorded from playing it, its manual and its help text; every name and line of
 * text is new. Numbers the original never showed are my own balance, and say so.
 */

// The twenty peoples. For each: how well each trade works for them (1.0 when not named), their wage, the yearly
// attacks, spells and spell books they gain or lose, and their two troops (attack, defence).
$peoples = [
    'human' => ['jobs' => [], 'troops' => ['sentinel' => [6, 3], 'banneret' => [8, 8]]],
    'reaver' => ['jobs' => ['druid' => 0.85, 'mage' => 0.85, 'builder' => 1.1, 'armourer' => 1.2],
        'attacks' => 1, 'books' => -1, 'spells' => -2, 'troops' => ['raider' => [7, 2], 'ravager' => [12, 5]]],
    'aerie' => ['jobs' => ['druid' => 0.85, 'farmer' => 0.9, 'armourer' => 1.1, 'builder' => 1.1],
        'attacks' => 1, 'spells' => -2, 'troops' => ['windguard' => [2, 10], 'skylancer' => [12, 4]]],
    'centaur' => ['wage' => 0.8, 'jobs' => ['druid' => 0.85, 'scientist' => 0.85, 'mage' => 0.9, 'farmer' => 1.1,
        'armourer' => 1.1, 'builder' => 1.25], 'turns' => 1, 'troops' => ['outrider' => [5, 3], 'charger' => [7, 8]]],
    'dwarf' => ['wage' => 1.1, 'jobs' => ['mage' => 0.8, 'druid' => 0.85, 'farmer' => 1.1], 'spells' => -1,
        'free_buildings' => true, 'troops' => ['delver' => [4, 4], 'ramrider' => [6, 9]]],
    'elf' => ['wage' => 1.1, 'jobs' => ['armourer' => 0.9, 'scientist' => 0.9, 'farmer' => 0.9, 'druid' => 1.1,
        'mage' => 1.1], 'attacks' => -1, 'books' => 1, 'spells' => 2,
        'troops' => ['bladesinger' => [7, 5], 'spellward' => [5, 8]]],
    'fey' => ['wage' => 1.1, 'jobs' => ['armourer' => 0.8, 'farmer' => 0.85, 'druid' => 1.3], 'attacks' => -1,
        'books' => 2, 'spells' => 4, 'start_buildings' => ['glade', 'wellspring'],
        'troops' => ['wisp' => [4, 2], 'thornknight' => [10, 10]]],
    'shade' => ['jobs' => ['armourer' => 0.9, 'builder' => 0.9, 'scientist' => 0.9, 'druid' => 1.2, 'mage' => 1.5],
        'attacks' => -1, 'books' => 1, 'spells' => 2, 'no_books' => ['life'],
        'troops' => ['wraith' => [6, 3], 'veil' => [1, 12]]],
    'ghoul' => ['wage' => 0.0, 'jobs' => ['scientist' => 0.75, 'armourer' => 0.8, 'farmer' => 0.8, 'builder' => 0.85,
        'druid' => 1.1, 'mage' => 1.15], 'spells' => 2, 'turns' => -1, 'no_books' => ['nature'],
        'troops' => ['gnawer' => [4, 1], 'duskhunter' => [6, 10]]],
    'goblin' => ['jobs' => ['druid' => 0.85, 'mage' => 0.85, 'builder' => 0.9, 'scientist' => 1.1, 'farmer' => 1.1,
        'alchemist' => 1.15], 'spells' => -2, 'turns' => 1, 'troops' => ['skulker' => [3, 3], 'gobchief' => [6, 4]]],
    'halfling' => ['jobs' => ['mage' => 0.9, 'armourer' => 1.1, 'alchemist' => 1.1, 'scientist' => 1.1,
        'farmer' => 1.2], 'spells' => -1, 'troops' => ['slinger' => [5, 4], 'stalwart' => [10, 7]]],
    'merfolk' => ['jobs' => ['druid' => 0.9, 'farmer' => 0.9, 'builder' => 1.1, 'scientist' => 1.1,
        'armourer' => 1.2, 'alchemist' => 1.2], 'attacks' => -1, 'no_books' => ['death'],
        'troops' => ['tidecaller' => [3, 6], 'surgeblade' => [14, 6]]],
    'minotaur' => ['jobs' => ['alchemist' => 0.9, 'builder' => 0.9, 'scientist' => 0.9, 'armourer' => 1.2],
        'attacks' => 1, 'spells' => -3, 'troops' => ['hornguard' => [6, 10], 'mazelord' => [10, 6]]],
    'ogre' => ['jobs' => ['druid' => 0.75, 'scientist' => 0.9, 'armourer' => 1.1, 'builder' => 1.15],
        'attacks' => 1, 'spells' => -2, 'troops' => ['brute' => [6, 3], 'crusher' => [10, 6]]],
    'orc' => ['jobs' => ['druid' => 0.9, 'alchemist' => 0.9, 'mage' => 0.9, 'farmer' => 1.1], 'attacks' => 1,
        'troops' => ['grunt' => [4, 3], 'warchief' => [8, 8]]],
    'mannikin' => ['jobs' => ['armourer' => 1.2, 'druid' => 1.2, 'farmer' => 1.2], 'attacks' => -2,
        'no_books' => ['death'], 'troops' => ['stringling' => [1, 4], 'woodenman' => [4, 1]]],
    'sprite' => ['jobs' => ['armourer' => 0.85, 'builder' => 0.85, 'alchemist' => 0.9, 'scientist' => 1.2,
        'mage' => 1.3], 'books' => 1, 'spells' => 3, 'troops' => ['glimmer' => [2, 6], 'oakheart' => [7, 9]]],
    'troll' => ['wage' => 0.85, 'jobs' => ['druid' => 0.95, 'armourer' => 1.05, 'builder' => 1.1, 'farmer' => 1.1],
        'spells' => -1, 'troops' => ['bonebreaker' => [8, 5], 'boulderer' => [5, 8]]],
    'wolfkin' => ['wage' => 0.5, 'jobs' => ['scientist' => 0.9, 'farmer' => 1.2, 'armourer' => 1.25],
        'attacks' => 3, 'no_building' => true, 'troops' => ['howler' => [4, 3], 'packlord' => [5, 7]]],
    'risen' => ['jobs' => ['druid' => 0.8, 'mage' => 0.8, 'builder' => 1.15, 'farmer' => 1.15], 'attacks' => 2,
        'books' => -1, 'no_books' => ['life'], 'troops' => ['bonewalker' => [1, 1], 'gravelord' => [4, 7]]],
];

// Every troop costs weapons (4 for levies, 10 for a people's first troop, 20 for its second) and eats like a person;
// its silver upkeep follows its strength: a tenth of a coin a month for each point of attack and defence.
$troop = static fn(int $weapons, int $attack, int $defence, ?string $people): array => array_filter([
    'cost' => ['weapons' => $weapons],
    'upkeep' => ['silver' => round(($attack + $defence) * 0.1, 2)],
    'food' => 0.075,
    'attack' => $attack,
    'defence' => $defence,
    'sell' => 0.5,
    'races' => $people === null ? null : [$people],
], static fn($v): bool => $v !== null);

$units = ['levy' => $troop(4, 2, 2, null) + ['start' => 100]];
$races = [];
$traits = [];
foreach ($peoples as $people => $p) {
    $keys = array_keys($p['troops']);
    foreach ($keys as $i => $key) {
        [$attack, $defence] = $p['troops'][$key];
        $units[$key] = $troop($i === 0 ? 10 : 20, $attack, $defence, $people);
    }
    $races[$people] = [
        'modifiers' => isset($p['jobs']['mage']) ? ['magic' => $p['jobs']['mage']] : [],
        'units' => $keys,
    ];
    $traits[$people] = array_filter([
        'jobs' => $p['jobs'],
        'wage' => $p['wage'] ?? null,
        'attacks' => $p['attacks'] ?? null,
        'spells' => $p['spells'] ?? null,
        'books' => $p['books'] ?? null,
        'turns' => $p['turns'] ?? null,
        'no_books' => $p['no_books'] ?? null,
        'free_buildings' => $p['free_buildings'] ?? null,
        'no_building' => $p['no_building'] ?? null,
        'start_buildings' => $p['start_buildings'] ?? null,
        'troops' => $keys,
    ], static fn($v): bool => $v !== null && $v !== []);
}
$races['fey']['buildings'] = ['glade', 'wellspring'];
// Mages cast the spells: hired like any worker, paid the same wage, and counted apart from the trades.
$units['mage'] = ['cost' => ['silver' => 50], 'upkeep' => ['silver' => 15], 'food' => 0.075, 'attack' => 0,
    'defence' => 0, 'sell' => 0, 'role' => 'mage'];

// The improvements: [stone, requires, excludes, peoples]. Stone is the original's where I saw it (library 100,
// town square 200, barracks 400, forge 250, shrine 400, chapel 650, farmstead 100, tavern 75); the rest is my balance,
// rising with each step of the tree. Each one costs a twentieth of its stone in silver a month to keep up.
$improvements = [
    // learning
    'library' => [100, [], []],
    'school' => [300, ['library'], []],
    'gallery' => [350, ['school'], []],
    'museum' => [400, ['school'], []],
    'academy' => [600, ['museum'], []],
    // trade
    'square' => [200, [], []],
    'fair' => [250, ['square'], []],
    'grainmarket' => [300, ['fair'], []],
    'townhall' => [400, ['square'], []],
    'marketplace' => [500, ['townhall'], []],
    'guild' => [600, ['marketplace'], []],
    'bank' => [800, ['guild'], []],
    // the army
    'barracks' => [400, [], []],
    'drillhall' => [500, ['barracks'], []],
    'gaol' => [700, ['drillhall', 'ziggurat'], []],
    'yard' => [600, ['drillhall'], []],
    'maze' => [800, ['yard'], [], ['minotaur']],
    'arena' => [700, ['yard', 'carnival'], []],
    'walls' => [600, ['yard'], []],
    'towers' => [700, ['walls'], []],
    'keep' => [900, ['towers'], ['bastion', 'citadel']],
    'palace' => [1200, ['keep'], []],
    'bastion' => [800, ['towers'], ['keep', 'palace']],
    'citadel' => [1200, ['bastion'], []],
    'tidepalace' => [1000, ['towers'], [], ['merfolk']],
    'skyhold' => [1000, ['towers'], [], ['aerie']],
    'warschool' => [900, ['towers'], []],
    // industry
    'forge' => [250, [], []],
    'armoury' => [400, ['forge'], []],
    'smithguild' => [500, ['armoury'], []],
    'mill' => [350, ['forge'], []],
    'loom' => [450, ['mill'], []],
    'sawmill' => [450, ['mill'], []],
    'mine' => [400, ['forge'], []],
    'masons' => [500, ['forge'], []],
    'sellswords' => [600, ['masons'], []],
    'infirmary' => [600, ['masons'], []],
    // faith
    'shrine' => [400, [], ['chapel', 'cathedral', 'almshouse']],
    'ziggurat' => [600, ['shrine'], []],
    'seer' => [800, ['ziggurat'], []],
    'spire' => [1000, ['seer'], []],
    'chapel' => [650, [], ['shrine', 'ziggurat', 'seer', 'spire']],
    'cathedral' => [900, ['chapel'], []],
    'almshouse' => [800, ['cathedral'], []],
    // the land
    'farmstead' => [100, [], []],
    'ditches' => [200, ['farmstead'], []],
    'cistern' => [350, ['ditches'], []],
    'grove' => [500, ['ditches'], []],
    'eldertree' => [800, ['grove'], []],
    'granary' => [300, ['farmstead'], []],
    'wagons' => [400, ['granary', 'forge'], []],
    // pastimes
    'tavern' => [75, [], []],
    'playhouse' => [200, ['tavern'], []],
    'carnival' => [350, ['playhouse'], []],
    'spirithall' => [800, ['carnival'], [], ['shade']],
    'wandhouse' => [800, ['carnival'], []],
    // the fey
    'glade' => [600, ['ditches', 'yard'], []],
    'wellspring' => [800, ['glade', 'cistern'], []],
];
// What the engine applies from them: output, attack and defence.
$effects = [
    'farmstead' => ['produces' => ['food' => 50]],
    'forge' => ['modifiers' => ['attack' => 1.05]],
    'towers' => ['modifiers' => ['defence' => 1.05]],      // levies fight 10% better from the towers
    'keep' => ['modifiers' => ['defence' => 1.05]],
    'palace' => ['modifiers' => ['attack' => 1.1]],        // levies attack 15% better
    'bastion' => ['modifiers' => ['defence' => 1.03]],
    'citadel' => ['modifiers' => ['defence' => 1.1]],
    'tavern' => ['modifiers' => ['attack' => 0.95, 'defence' => 0.95]],
    'masons' => ['modifiers' => ['build_cost' => 0.75]],
    'seer' => ['modifiers' => ['magic' => 1.2]],
    'gaol' => ['produces' => ['levy' => 50]],
    'maze' => ['produces' => ['mazelord' => 25]],
];
$buildings = [];
foreach ($improvements as $key => $b) {
    $buildings[$key] = array_filter([
        'cost' => ['stone' => $b[0]],
        'upkeep' => ['silver' => intdiv($b[0], 20)],
        'requires' => $b[1],
        'excludes' => $b[2],
        'races' => $b[3] ?? [],
        'max' => 1,
    ], static fn($v): bool => $v !== []) + ($effects[$key] ?? []);
}

// Spells: rune costs and difficulty are my balance (the original shows neither); casting the same spell again in a
// year triples its cost. A year is a real day.
$spell = static fn(string $book, int $runes, float $difficulty, string $target, array $effect): array => [
    'family' => 'magic', 'agent' => 'mage', 'cost' => ['runes' => $runes], 'difficulty' => $difficulty,
    'target' => $target, 'turns' => 0, 'loss' => 0.02, 'repeat_cost' => 3,
] + $effect + ['book' => $book];
$month = 180;     // minutes: a year of eight months in a real day
$ops = [
    'scry' => $spell('all', 50, 0.3, 'enemy', ['effect' => 'reveal']),
    // sorcery
    'pilfer' => $spell('sorcery', 60, 0.8, 'enemy', ['effect' => 'steal', 'resource' => 'silver', 'share' => 0.05]),
    'hex' => $spell('sorcery', 40, 0.6, 'enemy', ['effect' => 'modifier', 'modifiers' => ['upkeep.silver' => 1.1],
        'minutes' => 8 * $month]),
    'focus' => $spell('sorcery', 80, 0.5, 'self', ['effect' => 'modifier', 'modifiers' => ['magic' => 1.25],
        'minutes' => 8 * $month]),
    // nature
    'bounty' => $spell('nature', 40, 0.4, 'self', ['effect' => 'modifier', 'modifiers' => ['production.food' => 2.0],
        'minutes' => $month]),
    'tempest' => $spell('nature', 60, 0.7, 'enemy', ['effect' => 'modifier', 'modifiers' => ['production.food' => 0.5],
        'minutes' => 3 * $month]),
    'vigour' => $spell('nature', 50, 0.5, 'self', ['effect' => 'modifier', 'modifiers' => ['attack' => 1.15],
        'minutes' => 3 * $month]),
    'quake' => $spell('nature', 150, 1.2, 'enemy', ['effect' => 'destroy', 'destroys' => 'buildings',
        'share' => 0.1, 'daily' => 1]),
    // life
    'ward' => $spell('life', 50, 0.5, 'self', ['effect' => 'modifier', 'modifiers' => ['defence' => 1.2],
        'minutes' => 3 * $month]),
    'cheer' => $spell('life', 40, 0.4, 'self', ['effect' => 'modifier', 'modifiers' => ['growth' => 1.5],
        'minutes' => 3 * $month]),
    'splendour' => $spell('life', 100, 0.8, 'self', ['effect' => 'modifier', 'modifiers' => [
        'production.food' => 1.1, 'production.silver' => 1.1, 'production.stone' => 1.1,
        'production.weapons' => 1.1, 'production.runes' => 1.1], 'minutes' => 3 * $month]),
    // death
    'blight' => $spell('death', 50, 0.6, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['food'], 'share' => 0.2]),
    'plague' => $spell('death', 80, 0.9, 'enemy', ['effect' => 'modifier', 'modifiers' => ['growth' => 0.5],
        'minutes' => 4 * $month]),
    'stupor' => $spell('death', 90, 1.0, 'enemy', ['effect' => 'modifier', 'modifiers' => ['attack' => 0.8],
        'minutes' => 16 * $month]),
    'gloom' => $spell('death', 150, 1.2, 'enemy', ['effect' => 'modifier', 'modifiers' => ['housing' => 0.8],
        'minutes' => 24 * $month]),
    // chaos: the easiest to cast
    'dread' => $spell('chaos', 30, 0.4, 'enemy', ['effect' => 'modifier', 'modifiers' => ['growth' => 0.75],
        'minutes' => 3 * $month]),
    'siphon' => $spell('chaos', 30, 0.4, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['runes'], 'share' => 0.3]),
    'cinders' => $spell('chaos', 40, 0.5, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['silver'], 'share' => 0.1]),
];
$books = [];
foreach ($ops as $key => $op) {
    $books[$op['book']][] = $key;
    unset($ops[$key]['book']);
    $ops[$key]['daily'] ??= 15;
}

$score = ['levy' => 2];
foreach ($units as $key => $u) {
    if (($u['role'] ?? 'military') === 'military') {
        $score[$key] = ($u['attack'] + $u['defence']) / 2;
    }
}

return [
    'turn_model' => 'DailyTurns',
    // Eight months a day, none banked; a new county is protected for its first 20.
    'pace' => [
        'turns_per_day' => 8,
        'max_turns' => 8,
        'start_turns' => 8,
        'protection_turns' => 20,
    ],

    // Silver pays for everything. Food, weapons and runes lose 3% a month in store unless a granary, barracks or
    // ziggurat keeps them (src/FalconRuleset.php). Lore is the scholars' research.
    'resources' => [
        'silver' => ['start' => 15000, 'role' => 'money'],
        'food' => ['start' => 2000, 'role' => 'food', 'decay' => 0.03],
        'stone' => ['start' => 200],
        'weapons' => ['start' => 400, 'decay' => 0.03],
        'runes' => ['start' => 25, 'decay' => 0.03],
        'lore' => ['start' => 0],
    ],

    // 100 people, all put to work. There is no tax: wages are a cost and silver comes from the trades. People and
    // troops eat 0.075 bushels a month each. Growth is 10% a month while there is room; approval moves the room
    // (src/FalconRuleset.php). Housing is my balance.
    'population' => [
        'start' => 100,
        'growth' => 0.10,
        'overcrowd_loss' => 0.1,
        'food_per_person' => 0.075,
        'tax_per_person' => 0,
        'tax_rate' => ['min' => 0, 'default' => 0, 'max' => 0],
        'starvation_loss' => 0.1,
        'base_housing' => 0,
    ],

    // One kind of land: acres people live on, 2 silver a month each to hold. 100 to start; the market starts with
    // 20,000 acres at 545 silver each and gains 2,000 a day.
    'land' => [
        'types' => [
            'acre' => ['start' => 100, 'housing' => 20, 'upkeep' => ['silver' => 2]],
        ],
        'market' => [
            'stock' => 20000,
            'max_stock' => 40000,
            'refill_per_day' => 2000,
            'price' => 545,
            'price_per_acre' => 0,
            'max_per_turn' => 500,
            'starter_acres' => 300,
        ],
    ],

    'buildings' => $buildings,
    'units' => $units,

    // The eight trades, each at full skill (10.0); src/FalconRuleset.php puts every person in one and pays them.
    'jobs' => [
        'farmer' => ['produces' => ['food' => 1]],
        'armourer' => ['produces' => ['weapons' => 1]],
        'builder' => ['produces' => ['stone' => 1]],
        'alchemist' => ['produces' => ['silver' => 100]],
        'merchant' => ['produces' => ['silver' => 60]],       // my balance: the original's varies with the nation
        'scientist' => ['produces' => ['lore' => 1]],
        'druid' => ['produces' => ['runes' => 1]],
    ],

    'races' => $races,

    // A month's focus on hiring: a tenth of the people move into one trade and start at skill 5.0.
    'actions' => array_combine(
        ['hirefarmers', 'hirearmourers', 'hirebuilders', 'hirealchemists', 'hiremerchants', 'hirescientists',
            'hiredruids'],
        array_fill(0, 7, ['turns' => 1]),
    ),

    // Three objectives. Attacks cost no month; up to 7 a day; war must be declared first.
    'attack_types' => [
        'seize' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'land', 'share' => 0.1, 'turns' => 0],
        'abduct' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'people', 'share' => 0.1, 'turns' => 0],
        'plunder' => ['attackers' => 'all', 'defenders' => 'all', 'takes' => 'resources', 'share' => 0.15,
            'turns' => 0],
    ],
    // 3 rounds; 7 attacks a day at no cost in turns; troops fight by the approval ladder.
    //
    // Group attacks (RealmForge 0.6, docs/RULESETS.md#group-attacks): up to four counties of a league pool their armies in
    // one seizing, abduction or plunder (every attack type here can be grouped). A league has four hours to add troops, and
    // the group fights when the time is up or its opener sends it early. Each county keeps four fifths of its share of what
    // is taken, and the target loses all of it. The window, the size and the share are balance, not recorded.
    'combat' => [
        'rounds' => 3,
        'luck' => [0.85, 1.15],
        'loss_rate' => 0.05,
        'turns' => 0,
        'max_attacks' => 7,
        'morale' => [1.0, 0.95, 0.85, 0.7],
        'group' => ['enabled' => true, 'window_minutes' => 240, 'max_members' => 4, 'share' => 0.8],
    ],

    'ops' => $ops,

    // The original's treaties and their limits. Allies lend a fifth of their army; a protector lends a fifth of its
    // defence (the tribute the protected pays waits on the engine).
    'treaties' => [
        'peace' => ['limit' => null, 'peace' => true],
        'freetrade' => ['limit' => 3, 'peace' => true, 'aid' => true, 'modifiers' => ['upkeep.silver' => 0.97]],
        'kinship' => ['limit' => 3, 'peace' => true, 'modifiers' => ['growth' => 1.05]],
        'protector' => ['limit' => 1, 'peace' => true, 'defend' => 0.2],
        'alliance' => ['limit' => 2, 'peace' => true, 'aid' => true, 'defend' => 0.2],
        'truce' => ['limit' => null, 'peace' => true],
    ],
    'diplomacy' => [
        'require_war' => true,
        'aid_turns' => 0,
        'aid_daily' => 3,
        'aid_share' => 0.5,
    ],

    // The common market, in silver per unit: food 3.50, stone 4.50, weapons 6.50, runes 4.50.
    'market' => [
        'food' => ['price' => 3.5, 'stock' => 200000, 'max_stock' => 200000, 'refill_per_day' => 50000,
            'sell_share' => 0.5],
        'stone' => ['price' => 4.5, 'stock' => 50000, 'max_stock' => 50000, 'refill_per_day' => 10000,
            'sell_share' => 0.5],
        'weapons' => ['price' => 6.5, 'stock' => 50000, 'max_stock' => 50000, 'refill_per_day' => 10000,
            'sell_share' => 0.5],
        'runes' => ['price' => 4.5, 'stock' => 20000, 'max_stock' => 20000, 'refill_per_day' => 5000,
            'sell_share' => 0.5],
    ],
    // Deals wait 72 hours for an answer.
    'trade' => ['fee' => 0, 'deal_hours' => 72],

    // Approval, from best to worst (src/FalconRuleset.php sets the step from the approval rating).
    'unrest' => ['levels' => ['content', 'uneasy', 'restless', 'revolt']],

    // Each day the top county earns the Glass Falcon's gaze, with a gift for the year.
    'daily_prize' => ['top' => 1, 'resources' => ['silver' => 5000, 'runes' => 100]],

    // A ruler may abdicate and found a new county at once, once a round; a county nobody has played for 7 days is
    // cleared from the round.
    'defeat' => [
        'abdicate' => 'dead',
        'restart' => ['allowed' => true],
        'idle_days' => 7,
        'idle_action' => 'delete',
    ],

    // Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players). The strategy cannot read what the county's class
    // does with a month of hiring, so each hint gives it the worth of 3 plain turns (4 for alchemists, whose silver pays
    // for the rest). They build the farmstead, forge and town square first, and train levies, whom every people may. The
    // engine's strategy does the rest: it declares the war this game requires (diplomacy.require_war) before an attack.
    'computer' => [
        'names' => [
            'players' => ['Aldric', 'Maelis', 'Brannoch', 'Isolde', 'Corwin', 'Tamsin', 'Hadrian', 'Elowen', 'Garrick', 'Linnet'],
            'empires' => ['Highvale', 'Marrowmere', 'Glasswater', 'Falconreach', 'Thornwick County', 'Ravensmoor',
                'Silverfen', 'Eagle Crag', 'Dunhallow'],
        ],
        'build_order' => ['farmstead', 'granary', 'forge', 'square', 'library'],
        'unit_order' => ['levy'],
        'actions' => [
            'hirefarmers' => ['weight' => 3],
            'hirearmourers' => ['weight' => 3],
            'hirebuilders' => ['weight' => 3],
            'hirealchemists' => ['weight' => 4],
            'hiremerchants' => ['weight' => 3],
            'hirescientists' => ['weight' => 3],
            'hiredruids' => ['weight' => 3],
        ],
    ],

    'honours' => ['widest' => 'land', 'mightiest' => 'military', 'most_people' => 'population'],

    'score' => [
        'land' => 10,
        'population' => 1,
        'units' => $score,
        'buildings' => array_fill_keys(array_keys($buildings), 25),
    ],

    // ---- rules of the county's own (src/FalconRuleset.php)

    // Every person works. A new county's people are split this way, all at skill 7.0; skill rises a quarter point a
    // month to 10.0, and a new hire starts at 5.0 (7.0 with an academy). A worker's output is skill / 10. Each worker is
    // paid 15 silver a month (a people's wage changes it).
    'labour' => [
        'mix' => ['farmer' => 0.15, 'armourer' => 0.10, 'builder' => 0.20, 'alchemist' => 0.30, 'merchant' => 0.05,
            'scientist' => 0.10, 'druid' => 0.10],
        'wage' => 15,
        'start_skill' => 7.0,
        'hire_skill' => 5.0,
        'max_skill' => 10.0,
        'skill_per_month' => 0.25,
        'hire_share' => 0.1,
        'hire_actions' => [
            'hirefarmers' => 'farmer', 'hirearmourers' => 'armourer', 'hirebuilders' => 'builder',
            'hirealchemists' => 'alchemist', 'hiremerchants' => 'merchant', 'hirescientists' => 'scientist',
            'hiredruids' => 'druid',
        ],
        // improvements that make a trade (or every trade) work better
        'bonuses' => [
            'library' => ['scientist' => 1.1],
            'school' => ['all' => 1.03],
            'fair' => ['merchant' => 1.05],
            'marketplace' => ['merchant' => 1.1],
            'smithguild' => ['armourer' => 1.1],
            'mill' => ['all' => 1.02],
            'loom' => ['all' => 1.03],
            'sawmill' => ['builder' => 1.15],
            'ditches' => ['farmer' => 1.05],
            'cistern' => ['farmer' => 1.1],
            'spire' => ['druid' => 1.1],
            'carnival' => ['all' => 0.95],
        ],
    ],

    // The peoples' own rules: trade output, wage, and the yearly attacks, spells and books they gain or lose.
    'peoples' => $traits,

    // Approval: 50% to start, drifting 2 points a month toward 70% plus what improvements add for good; improvements
    // that lift it a little each year; hunger costs 10 points and unpaid upkeep 5. It moves the room people have
    // (half at 0%, the full room at 50%, half again at 100%) and the step on the ladder.
    'approval' => [
        'start' => 50,
        'drift_to' => 70,
        'drift' => 2,
        'hungry' => 10,
        'unpaid' => 5,
        'steps' => [60, 45, 30],            // content at 60 or more, uneasy at 45, restless at 30, else revolt
        'lasting' => ['museum' => 2, 'townhall' => 3, 'arena' => 2],
        'monthly' => ['gallery' => 1, 'shrine' => 0.125, 'chapel' => 0.25, 'tavern' => 0.375, 'playhouse' => 0.125,
            'carnival' => 0.25],
        'softens' => ['almshouse' => 0.5],
    ],

    // Lore: each point per acre cuts every upkeep by 1%, up to 25%.
    'research' => ['resource' => 'lore', 'per_point' => 0.01, 'max_cut' => 0.25],

    // Stores that stop decay, and the improvements that train troops.
    'storage' => ['granary' => 'food', 'barracks' => 'weapons', 'ziggurat' => 'runes'],
    'training' => ['yard' => ['from' => 'levy', 'to' => 0, 'share' => 0.01],
        'warschool' => ['from' => 0, 'to' => 1, 'share' => 0.01]],
    'bank_interest' => ['building' => 'bank', 'rate' => 0.02, 'max' => 100000],
    'mine' => ['building' => 'mine', 'silver' => 300],
    'walls' => ['building' => 'walls', 'share' => 0.9],
    'skyhold' => ['building' => 'skyhold', 'people' => 0.2],

    // The spell books, for the README and the engine's coming spell books (docs/ENGINE_CHANGES.md item 16).
    'books' => $books,

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes): every theme uses the humanist font; players pick one
    // on the Preferences page. Heraldry (deep blue and heraldic gold) is the default; Glass is pale glass and cobalt.
    'theme' => ['font' => 'humanist'],
    'themes' => [
        'heraldry' => ['colors' => ['bg' => '#0f1726', 'panel' => '#18233a', 'line' => '#2e3d5c', 'text' => '#e6eaf2',
            'muted' => '#9aa6bd', 'accent' => '#d4af37', 'ok' => '#7cc49a', 'bad' => '#ef7a6b', 'warn' => '#e8c25a']],
        'glass' => ['colors' => ['bg' => '#eef3f8', 'panel' => '#fbfdff', 'line' => '#c3cfdd', 'text' => '#16202e',
            'muted' => '#5a6779', 'accent' => '#1f5fa8', 'ok' => '#2d7046', 'bad' => '#b0302a', 'warn' => '#8a6100']],
    ],
    'default_theme' => 'heraldry',
];
