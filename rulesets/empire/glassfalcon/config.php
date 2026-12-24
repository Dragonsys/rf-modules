<?php

declare(strict_types=1);

/**
 * Ruleset "glassfalcon": The Glass Falcon. Its identity (key, name, tagline, family, version) is in ruleset.json; this
 * file holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php).
 * Its wording is in lang/en.php; its rules of its own (what a trade makes, approval, research, storage, training, the
 * wear of war on the army, the pacts' uneven terms, the Falcon's powers and the sellswords' offers) are in
 * src/FalconRuleset.php, with their numbers in the sections after the engine's.
 *
 * A turn is one month of the county, and a real day is a year of eight months. The rules and their proportions follow
 * the 1990s door game this remakes, as recorded from playing it, its manual and its help text; every name and line of
 * text is new. Numbers the original never showed are my own balance, and say so.
 */

// The twenty peoples. For each: how well each trade works for them (1.0 when not named), their wage, the yearly
// attacks, spells and spell books they gain or lose, the turns a day they gain or lose, and their two troops (attack,
// defence). The engine reads the wage, attacks, spells, books and turns as the race's modifiers (`wage`, `+attacks`,
// `+ops`, `+books`, `+turns`) and the mages' factor as `magic`; the class reads the rest.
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
    'trade' => true,      // troops may go in trade deals and aid, and arrive the worse for it (src/FalconRuleset.php)
    'races' => $people === null ? null : [$people],
], static fn($v): bool => $v !== null);

$units = ['levy' => $troop(4, 2, 2, null) + ['start' => 100]];
$races = [];
$traits = [];
$noBooks = [];
foreach ($peoples as $people => $p) {
    $keys = array_keys($p['troops']);
    foreach ($keys as $i => $key) {
        [$attack, $defence] = $p['troops'][$key];
        $units[$key] = $troop($i === 0 ? 10 : 20, $attack, $defence, $people);
    }
    $races[$people] = [
        'modifiers' => array_filter([
            'magic' => $p['jobs']['mage'] ?? null,
            'wage' => $p['wage'] ?? null,
            '+attacks' => $p['attacks'] ?? null,
            '+ops' => $p['spells'] ?? null,
            '+books' => $p['books'] ?? null,
            '+turns' => $p['turns'] ?? null,
        ], static fn($v): bool => $v !== null),
        'units' => $keys,
    ];
    foreach ($p['no_books'] ?? [] as $book) {
        $noBooks[$book][] = $people;
    }
    $traits[$people] = array_filter([
        'jobs' => array_diff_key($p['jobs'], ['mage' => 1]),
        'free_buildings' => $p['free_buildings'] ?? null,
        'no_building' => $p['no_building'] ?? null,
        'start_buildings' => $p['start_buildings'] ?? null,
        'troops' => $keys,
    ], static fn($v): bool => $v !== null && $v !== []);
}
$races['fey']['buildings'] = ['glade', 'wellspring'];
// Sellswords: a band of hired blades from no people, never trained, who come only when a company offers them
// (offers.sellswords, or the hire_sellswords action). They are strong for their keep. Balance.
$units['sellsword'] = ['cost' => ['silver' => 30], 'upkeep' => ['silver' => 1.1], 'food' => 0.075, 'attack' => 7,
    'defence' => 4, 'sell' => 0, 'buyable' => false, 'trade' => true];

// The improvements: [stone, requires, excludes, peoples]. Stone is the original's where I saw it (library 100,
// town square 200, barracks 400, forge 250, shrine 400, chapel 650, farmstead 100, tavern 75); the rest is my balance,
// rising with each step of the tree. Each one costs a twentieth of its stone in silver a month to keep up, takes a
// month for each 300 stone (at least one) to raise, one at a time, and stands on an acre for each 200 stone (at least
// one) of the housing land, which no one then lives on and no attack can take. The months and acres are my balance.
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
    'seer' => ['modifiers' => ['magic' => 1.2, '+ops' => 2]],
    'gaol' => ['produces' => ['levy' => 50]],
    'maze' => ['produces' => ['mazelord' => 25]],
    'mine' => ['produces' => ['silver' => 300]],
    // what a building adds to a day's limits (which one the original tied each to I did not record): the drill hall
    // an attack, the seer's house (above) and the mage spire 2 and 3 spells, the wandwrights' house a spell book, and
    // the Shades' hall of whispers no limit on spells at all
    'drillhall' => ['modifiers' => ['+attacks' => 1]],
    'spire' => ['modifiers' => ['+ops' => 3]],
    'wandhouse' => ['modifiers' => ['+books' => 1]],
    'spirithall' => ['modifiers' => ['+ops' => 1000]],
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
        'build_turns' => max(1, (int)ceil($b[0] / 300)),
        'acres' => max(1, (int)round($b[0] / 200)),
        'land' => 'acre',
    ], static fn($v): bool => $v !== []) + ($effects[$key] ?? []);
}

// Spells: rune costs and difficulty are my balance (the original shows neither); casting the same spell again in a
// year triples its cost. A year is a real day. Mages cast them, and a spell that fails never names its caster
// (`exposure` 0). Every book holds four spells; far sight is in no book, so every county has it.
$spell = static fn(string $book, int $runes, float $difficulty, string $target, array $effect): array => [
    'family' => 'magic', 'agent' => 'mage', 'cost' => ['runes' => $runes], 'difficulty' => $difficulty,
    'target' => $target, 'turns' => 0, 'loss' => 0.02, 'repeat_cost' => 3, 'exposure' => 0.0,
] + $effect + ['group' => $book];
$month = 180;     // minutes: a year of eight months in a real day
$ops = [
    'scry' => ['group' => null] + $spell('all', 50, 0.3, 'enemy', ['effect' => 'reveal']),
    // sorcery
    'pilfer' => $spell('sorcery', 60, 0.8, 'enemy', ['effect' => 'steal', 'resource' => 'silver', 'share' => 0.05]),
    'hex' => $spell('sorcery', 40, 0.6, 'enemy', ['effect' => 'modifier', 'modifiers' => ['upkeep.silver' => 1.1],
        'minutes' => 8 * $month]),
    'focus' => $spell('sorcery', 80, 0.5, 'self', ['effect' => 'modifier', 'modifiers' => ['magic' => 1.25],
        'minutes' => 8 * $month]),
    'charm' => $spell('sorcery', 90, 0.9, 'enemy', ['effect' => 'steal', 'resource' => 'population', 'share' => 0.03]),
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
    'cheer' => $spell('life', 40, 0.4, 'self', ['effect' => 'meter', 'meters' => ['approval' => 10]]),
    'splendour' => $spell('life', 100, 0.8, 'self', ['effect' => 'modifier', 'modifiers' => [
        'production.food' => 1.1, 'production.silver' => 1.1, 'production.stone' => 1.1,
        'production.weapons' => 1.1, 'production.runes' => 1.1], 'minutes' => 3 * $month]),
    'lift' => $spell('life', 40, 0.3, 'self', ['effect' => 'dispel']),
    // death
    'blight' => $spell('death', 50, 0.6, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['food'], 'share' => 0.2]),
    'plague' => $spell('death', 80, 0.9, 'enemy', ['effect' => 'modifier', 'modifiers' => ['growth' => 0.5],
        'minutes' => 4 * $month]),
    'stupor' => $spell('death', 90, 1.0, 'enemy', ['effect' => 'modifier', 'modifiers' => ['attack' => 0.8,
        '+attacks' => -2], 'minutes' => 16 * $month]),
    'gloom' => $spell('death', 150, 1.2, 'enemy', ['effect' => 'modifier', 'modifiers' => ['housing' => 0.8],
        'minutes' => 24 * $month]),
    // chaos: the easiest to cast
    'dread' => $spell('chaos', 30, 0.4, 'enemy', ['effect' => 'modifier', 'modifiers' => ['growth' => 0.75],
        'minutes' => 3 * $month]),
    'siphon' => $spell('chaos', 30, 0.4, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['runes'], 'share' => 0.3]),
    'cinders' => $spell('chaos', 40, 0.5, 'enemy', ['effect' => 'destroy', 'destroys' => 'resources',
        'keys' => ['silver'], 'share' => 0.1]),
    'discord' => $spell('chaos', 50, 0.6, 'enemy', ['effect' => 'meter', 'meters' => ['approval' => -10]]),
];
// The five books: an empire learns up to op_groups.max of them for good, and a people that may never learn one is
// left off its list of peoples.
$books = ['sorcery', 'nature', 'life', 'death', 'chaos'];
$bookGroups = [];
foreach ($books as $book) {
    $bookGroups[$book] = isset($noBooks[$book]) ? ['races' => array_values(array_diff(array_keys($peoples), $noBooks[$book]))] : [];
}
foreach ($ops as $key => $op) {
    if ($op['group'] === null) {
        unset($ops[$key]['group']);
    }
}

// A trade's skill: a new hire starts at 5.0, the first people at 7.0, and it rises 2 points a day (a quarter point for
// each of the eight months) up to 10.0.
$skill = ['start' => 5.0, 'max' => 10.0, 'first_start' => 7.0, 'rise' => 2.0];

$score = ['levy' => 2];
foreach ($units as $key => $u) {
    if (($u['role'] ?? 'military') === 'military') {
        $score[$key] = ($u['attack'] + $u['defence']) / 2;
    }
}

return [
    'turn_model' => 'DailyTurns',
    // Eight months a day; a new county is protected for its first 20. A county keeps at most 9 in store, so that a
    // people's extra turn a day (+turns, daily run) has room to land: a county that spends its months each day gets
    // them all, and one that lets them pile up loses what goes over 9.
    'pace' => [
        'turns_per_day' => 8,
        'max_turns' => 9,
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

    // 100 people, all at work to begin with. There is no tax: wages are a cost and silver comes from the trades. People
    // and troops eat 0.075 bushels a month each. Growth is 10% a month while there is room; the new people are idle
    // until hired. Approval moves the room, and the acres under improvements house no one (src/FalconRuleset.php).
    // Housing is my balance.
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
    // 20,000 acres and gains 2,000 a day, at 545 silver each for a county with no land and 14 more for each acre the
    // buyer already holds. An improvement stands on a number of these acres (see `buildings`), and an attack takes only
    // the acres no improvement stands on.
    //
    // An acre houses 2 people at 50% approval, and the extra 14 silver an acre are my balance, tuned in simulated
    // rounds. At 20 people an acre and a flat 545 silver, an acre paid for itself in a day: every county's silver ran
    // to hundreds of millions, its people outgrew the common market's grain, the famine drove approval to nothing and
    // the market's whole stock of land was bought out. With these two numbers a county grows by some tens of acres a
    // day, and its price rises with its size.
    'land' => [
        'types' => [
            'acre' => ['start' => 100, 'housing' => 2, 'upkeep' => ['silver' => 2]],
        ],
        'market' => [
            'stock' => 20000,
            'max_stock' => 40000,
            'refill_per_day' => 2000,
            'price' => 545,
            'price_per_acre' => 14,
            'max_per_turn' => 500,
            'starter_acres' => 300,
        ],
    ],

    'buildings' => $buildings,
    'units' => $units,

    // The workers (RealmForge 0.3's `jobs`): a player hires them from the people who are not at work, and lays them
    // off again, at any time and for no turns. Each draws 15 silver a month (a people's wage changes it). The seven
    // trades make their output times skill / 10; a new hire starts at skill 5.0 (the starting workers at 7.0), and
    // skill rises 2 points a real day, a quarter point for each of the eight months, up to 10.0. The mages make nothing
    // and have no skill: they cast the spells. The starting 100 people are split as `start` says.
    'jobs' => [
        'farmer' => ['produces' => ['food' => 1], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 15],
        'armourer' => ['produces' => ['weapons' => 1], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 10],
        'builder' => ['produces' => ['stone' => 1], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 20],
        'alchemist' => ['produces' => ['silver' => 100], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 30],
        // my balance: the original's merchants' output varies with the nation
        'merchant' => ['produces' => ['silver' => 60], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 5],
        'scientist' => ['produces' => ['lore' => 1], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 10],
        'druid' => ['produces' => ['runes' => 1], 'wage' => ['silver' => 15], 'skill' => $skill, 'start' => 10],
        'mage' => ['produces' => [], 'wage' => ['silver' => 15]],
    ],

    'races' => $races,

    // One improvement at a time (RealmForge 0.3's `construction`). Pulling one down frees its acres and gives nothing
    // back: the dwarves build for nothing, and a refund would let them raise and raze for stone.
    'construction' => ['slots' => 1],

    // A quarter of each month's upkeep and wages is due at once, and the rest may wait as debt, which grows 5% each
    // real day (balance); the empire page pays it, and auto-pay clears it each month. Missing the quarter is what
    // counts as unpaid and costs approval.
    'upkeep' => ['due_share' => 0.25, 'interest' => 0.05],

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
    // The spell books: a county learns three of the five, for good (a people may have more or fewer: +books), and a
    // book gives it its four spells. A people that may never learn a book is left off that book's list. At most 15
    // spells a day in all (a people or an improvement may add: +ops), far sight not counted. Far sight is in no book, so
    // every county has it.
    'op_groups' => ['max' => 3, 'groups' => $bookGroups],
    'op_limits' => ['per_day' => 15, 'exempt' => ['scry']],

    // The original's treaties and their limits. Allies lend a fifth of their army. The protector (who proposes the
    // oath) lends a fifth of its defence and the protected pays it a tenth of its silver income, and at most one oath
    // binds a county, on either side. Open markets and kinship are uneven, and so have no terms here: their numbers are
    // in `pacts` and are worked out for each side by treatyModifiers(). A pledge of no war cancels an alliance's help
    // against the other partner.
    'treaties' => [
        'peace' => ['limit' => null, 'peace' => true],
        'freetrade' => ['limit' => 3, 'peace' => true, 'aid' => true],
        'kinship' => ['limit' => 3, 'peace' => true],
        'protector' => ['limit' => 1, 'peace' => true, 'proposer' => ['defend' => 0.2],
            'acceptor' => ['defend' => 0, 'tribute' => ['silver' => 0.1]]],
        'alliance' => ['limit' => 2, 'peace' => true, 'aid' => true, 'defend' => 0.2],
        'truce' => ['limit' => null, 'peace' => true, 'blocks_defend' => true],
    ],
    'diplomacy' => [
        'require_war' => true,
        'aid_turns' => 0,
        'aid_daily' => 3,
        'aid_share' => 0.5,
    ],

    // The common market, in silver per unit: food 3.50, stone 4.50, weapons 6.50, runes 4.50. Its stocks are my
    // balance. The grain's is large because a county can hire farmers but the computer rulers never do (a farmer's
    // bushel costs 15 silver in wages and sells for 3.50), so they live on what they buy.
    'market' => [
        'food' => ['price' => 3.5, 'stock' => 400000, 'max_stock' => 400000, 'refill_per_day' => 100000,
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

    // Two meters, each 0 to 100. Approval starts at 50 and is moved each month by src/FalconRuleset.php (see `approval`);
    // spells and the pacts move it too. The army's quality starts at 100 and recovers 5 points a month at home; each attack
    // wears it down (see `army_quality`). Both are shown on the county's page.
    'meters' => [
        'approval' => ['start' => 50, 'min' => 0, 'max' => 100],
        'quality' => ['start' => 100, 'min' => 0, 'max' => 100, 'toward' => 100, 'drift' => 5],
    ],

    // Approval, from best to worst, follows the approval meter: content from 60, uneasy from 45, restless from 30, and
    // in revolt below that.
    'unrest' => ['levels' => ['content', 'uneasy', 'restless', 'revolt'], 'meter' => 'approval',
        'thresholds' => [60, 45, 30]],

    // Each day the top county earns the Glass Falcon's gift for the year...
    'daily_prize' => ['top' => 1, 'resources' => ['silver' => 5000, 'runes' => 100]],
    // ...and, scoring 2,000 or more (balance), holds the Falcon's gaze for the day: its workers do 10% more (its scholars
    // 40% more: 30% on top), its approval rises a point a month, and its far sight never fails. These are bonuses the
    // class reads (+work, +scholars, +approval, +sight) and they go with the title.
    'daily_titles' => [
        'falcon' => ['category' => 'score', 'min' => 2000, 'points' => 1,
            'modifiers' => ['+work' => 0.1, '+scholars' => 0.3, '+approval' => 1, '+sight' => 1]],
    ],

    // Passing sellswords (RealmForge 0.4's offers; balance, the original's numbers are not recorded). A company of 100
    // sellswords offers itself for 1,500 silver, which is a half of what the hire_sellswords action asks; it stays a day.
    // A county with a sellswords' hall is offered one 35% of the days on top of the 5% every county has (see `mercenaries`).
    'offers' => [
        'sellswords' => ['price' => ['silver' => 1500], 'action' => 'hire_sellswords', 'params' => ['amount' => 100],
            'hours' => 24, 'max_open' => 1, 'chance' => 0.05],
    ],
    // Hiring sellswords for silver, 30 each, with no turn spent (src/FalconRuleset.php gives the troops).
    'ruleset_actions' => [
        'hire_sellswords' => ['params' => ['amount'], 'max_amount' => 500, 'turns' => 0, 'cost' => ['silver' => 30],
            'in_protection' => false],
    ],

    // A ruler may abdicate and found a new county at once, once a round; a county nobody has played for 7 days is
    // cleared from the round.
    'defeat' => [
        'abdicate' => 'dead',
        'restart' => ['allowed' => true],
        'idle_days' => 7,
        'idle_action' => 'delete',
    ],

    // Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players). They build the farmstead, forge and town square
    // first, then the chain of improvements that ends in the counting house, and train levies, whom every people may. The
    // engine's strategy does the rest: it hires workers (the `jobs`), learns spell books, pays debt, declares the war this
    // game requires (diplomacy.require_war) before an attack and takes a league's part in group attacks. These numbers
    // are all balance, from simulated rounds:
    //  - they never lay off a worker, since the strategy judges a trade by what it makes against its wage, finds every
    //    trade but the alchemists' and merchants' a loss and would lay off the farmers, rune-carvers and the rest, and
    //    with them the grain and the runes the spells need;
    //  - they never pull an improvement down, which only wasted stone;
    //  - they buy land and cast spells more readily than the strategy's default (priorities of 0 to 10), and raiders
    //    seek treaties, so that a league forms and group attacks have members.
    'computer' => [
        'names' => [
            'players' => ['Aldric', 'Maelis', 'Brannoch', 'Isolde', 'Corwin', 'Tamsin', 'Hadrian', 'Elowen', 'Garrick', 'Linnet'],
            'empires' => ['Highvale', 'Marrowmere', 'Glasswater', 'Falconreach', 'Thornwick County', 'Ravensmoor',
                'Silverfen', 'Eagle Crag', 'Dunhallow'],
        ],
        'build_order' => ['farmstead', 'granary', 'forge', 'square', 'library', 'townhall', 'marketplace', 'guild', 'bank'],
        'unit_order' => ['levy'],
        'actions' => ['fire' => ['never' => true], 'demolish' => ['never' => true]],
        'personalities' => [
            'builder' => ['priorities' => ['land' => 5, 'ops' => 3]],
            'raider' => ['priorities' => ['land' => 5, 'ops' => 4, 'diplomacy' => 3]],
            'trader' => ['priorities' => ['land' => 5, 'ops' => 3]],
            'turtle' => ['priorities' => ['land' => 5, 'ops' => 3]],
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

    // What a worker makes, besides the skill (`jobs`): a worker's output is skill / 10 times its people's factor
    // (`peoples`), times these improvements' bonuses, times the Falcon's gaze (+work and +scholars) when the county
    // holds it. Below 40% approval people work less, down to half at 0%. An academy lets a new hire start at 7.0.
    'labour' => [
        'trained' => ['building' => 'academy', 'skill' => 7.0],
        'discontent' => ['below' => 40, 'floor' => 0.5],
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

    // The peoples' own rules: what each trade makes for them, what they build, and the troops they train. (Their
    // wage, attacks, spells, books and turns are the engine's, in `races`.)
    'peoples' => $traits,

    // Approval (the approval meter): drifting 2 points a month toward 70 plus what improvements add for good;
    // improvements that lift it a little each month; the Falcon's gaze and open markets (+approval) a little more or less;
    // hunger costs 10 points and unpaid upkeep 5 (an almshouse halves both). It moves the room people have (half at 0%,
    // the full room at 50%, half again at 100%) and the step on the ladder (`unrest`).
    'approval' => [
        'drift_to' => 70,
        'drift' => 2,
        'hungry' => 10,
        'unpaid' => 5,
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
    'walls' => ['building' => 'walls', 'share' => 0.9],
    'skyhold' => ['building' => 'skyhold', 'people' => 0.2],

    // The army's quality (the quality meter): troops fight at `floor` of their strength at quality 0 and all of it at 100.
    // Each attack costs the attacker `wear` points, and a win over a defence more than `overkill` times weaker costs
    // `overkill_wear` points more for each whole step above, up to `overkill_max`; an infirmary leaves half of it. The
    // numbers are my balance (the original does not show them).
    'army_quality' => ['floor' => 0.5, 'wear' => 6, 'overkill' => 2.0, 'overkill_wear' => 2, 'overkill_max' => 6,
        'infirmary' => ['building' => 'infirmary', 'share' => 0.5]],

    // Goods on the road (a trade deal or aid): food, weapons and runes lose 5% unless the sender keeps wagons, and troops
    // sent this way bring quality 60 into the receiving army. Balance.
    'transit' => ['spoils' => ['food' => 0.05, 'weapons' => 0.05, 'runes' => 0.05], 'carried_by' => 'wagons',
        'traded_quality' => 60],

    // The uneven pacts: open markets cut the wages of the larger county (more acres) by 5%, the smaller county's are
    // unchanged; kinship makes people grow 3% faster for each whole ratio of the partner's acres to one's own (that
    // ratio held between half and double), and 0.5% faster again for each day the pact has stood, up to 8 days. Balance.
    'pacts' => [
        'freetrade' => ['larger_wage' => 0.95],
        'kinship' => ['ratio_min' => 0.5, 'ratio_max' => 2.0, 'per_ratio' => 0.03, 'per_day' => 0.005, 'max_days' => 8],
    ],

    // The sellswords' hall: its county is offered a company of 100 on 35% of the days (balance).
    'mercenaries' => ['building' => 'sellswords', 'unit' => 'sellsword', 'chance' => 0.35, 'company' => 100],

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/glassfalcon.md's
    // prompts, WebP files in assets/ (the favicon is the logo as a 256 px PNG). Each sits beside the thing's name.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'races' => [
            'human' => 'race-human.webp', 'reaver' => 'race-reaver.webp', 'aerie' => 'race-aerie.webp',
            'centaur' => 'race-centaur.webp', 'dwarf' => 'race-dwarf.webp', 'elf' => 'race-elf.webp',
            'fey' => 'race-fey.webp', 'shade' => 'race-shade.webp', 'ghoul' => 'race-ghoul.webp',
            'goblin' => 'race-goblin.webp', 'halfling' => 'race-halfling.webp',
            'merfolk' => 'race-merfolk.webp', 'minotaur' => 'race-minotaur.webp', 'ogre' => 'race-ogre.webp',
            'orc' => 'race-orc.webp', 'mannikin' => 'race-mannikin.webp', 'sprite' => 'race-sprite.webp',
            'troll' => 'race-troll.webp', 'wolfkin' => 'race-wolfkin.webp', 'risen' => 'race-risen.webp'
        ],
        'land_types' => ['acre' => 'land-acre.webp'],
        'buildings' => [
            'library' => 'building-library.webp', 'school' => 'building-school.webp',
            'gallery' => 'building-gallery.webp', 'museum' => 'building-museum.webp',
            'academy' => 'building-academy.webp', 'square' => 'building-square.webp',
            'fair' => 'building-fair.webp', 'grainmarket' => 'building-grainmarket.webp',
            'townhall' => 'building-townhall.webp', 'marketplace' => 'building-marketplace.webp',
            'guild' => 'building-guild.webp', 'bank' => 'building-bank.webp',
            'barracks' => 'building-barracks.webp', 'drillhall' => 'building-drillhall.webp',
            'gaol' => 'building-gaol.webp', 'yard' => 'building-yard.webp', 'maze' => 'building-maze.webp',
            'arena' => 'building-arena.webp', 'walls' => 'building-walls.webp',
            'towers' => 'building-towers.webp', 'keep' => 'building-keep.webp',
            'palace' => 'building-palace.webp', 'bastion' => 'building-bastion.webp',
            'citadel' => 'building-citadel.webp', 'tidepalace' => 'building-tidepalace.webp',
            'skyhold' => 'building-skyhold.webp', 'warschool' => 'building-warschool.webp',
            'forge' => 'building-forge.webp', 'armoury' => 'building-armoury.webp',
            'smithguild' => 'building-smithguild.webp', 'mill' => 'building-mill.webp',
            'loom' => 'building-loom.webp', 'sawmill' => 'building-sawmill.webp',
            'mine' => 'building-mine.webp', 'masons' => 'building-masons.webp',
            'sellswords' => 'building-sellswords.webp', 'infirmary' => 'building-infirmary.webp',
            'shrine' => 'building-shrine.webp', 'ziggurat' => 'building-ziggurat.webp',
            'seer' => 'building-seer.webp', 'spire' => 'building-spire.webp',
            'chapel' => 'building-chapel.webp', 'cathedral' => 'building-cathedral.webp',
            'almshouse' => 'building-almshouse.webp', 'farmstead' => 'building-farmstead.webp',
            'ditches' => 'building-ditches.webp', 'cistern' => 'building-cistern.webp',
            'grove' => 'building-grove.webp', 'eldertree' => 'building-eldertree.webp',
            'granary' => 'building-granary.webp', 'wagons' => 'building-wagons.webp',
            'tavern' => 'building-tavern.webp', 'playhouse' => 'building-playhouse.webp',
            'carnival' => 'building-carnival.webp', 'spirithall' => 'building-spirithall.webp',
            'wandhouse' => 'building-wandhouse.webp', 'glade' => 'building-glade.webp',
            'wellspring' => 'building-wellspring.webp'
        ],
        'units' => [
            'levy' => 'unit-levy.webp', 'sentinel' => 'unit-sentinel.webp', 'banneret' => 'unit-banneret.webp',
            'raider' => 'unit-raider.webp', 'ravager' => 'unit-ravager.webp',
            'windguard' => 'unit-windguard.webp', 'skylancer' => 'unit-skylancer.webp',
            'outrider' => 'unit-outrider.webp', 'charger' => 'unit-charger.webp',
            'delver' => 'unit-delver.webp', 'ramrider' => 'unit-ramrider.webp',
            'bladesinger' => 'unit-bladesinger.webp', 'spellward' => 'unit-spellward.webp',
            'wisp' => 'unit-wisp.webp', 'thornknight' => 'unit-thornknight.webp',
            'wraith' => 'unit-wraith.webp', 'veil' => 'unit-veil.webp', 'gnawer' => 'unit-gnawer.webp',
            'duskhunter' => 'unit-duskhunter.webp', 'skulker' => 'unit-skulker.webp',
            'gobchief' => 'unit-gobchief.webp', 'slinger' => 'unit-slinger.webp',
            'stalwart' => 'unit-stalwart.webp', 'tidecaller' => 'unit-tidecaller.webp',
            'surgeblade' => 'unit-surgeblade.webp', 'hornguard' => 'unit-hornguard.webp',
            'mazelord' => 'unit-mazelord.webp', 'brute' => 'unit-brute.webp', 'crusher' => 'unit-crusher.webp',
            'grunt' => 'unit-grunt.webp', 'warchief' => 'unit-warchief.webp',
            'stringling' => 'unit-stringling.webp', 'woodenman' => 'unit-woodenman.webp',
            'glimmer' => 'unit-glimmer.webp', 'oakheart' => 'unit-oakheart.webp',
            'bonebreaker' => 'unit-bonebreaker.webp', 'boulderer' => 'unit-boulderer.webp',
            'howler' => 'unit-howler.webp', 'packlord' => 'unit-packlord.webp',
            'bonewalker' => 'unit-bonewalker.webp', 'gravelord' => 'unit-gravelord.webp',
            'sellsword' => 'unit-sellsword.webp'
        ],
        'ops' => [
            'scry' => 'op-scry.webp', 'pilfer' => 'op-pilfer.webp', 'hex' => 'op-hex.webp',
            'focus' => 'op-focus.webp', 'charm' => 'op-charm.webp', 'bounty' => 'op-bounty.webp',
            'tempest' => 'op-tempest.webp', 'vigour' => 'op-vigour.webp', 'quake' => 'op-quake.webp',
            'ward' => 'op-ward.webp', 'cheer' => 'op-cheer.webp', 'splendour' => 'op-splendour.webp',
            'lift' => 'op-lift.webp', 'blight' => 'op-blight.webp', 'plague' => 'op-plague.webp',
            'stupor' => 'op-stupor.webp', 'gloom' => 'op-gloom.webp', 'dread' => 'op-dread.webp',
            'siphon' => 'op-siphon.webp', 'cinders' => 'op-cinders.webp', 'discord' => 'op-discord.webp'
        ],
        'attack_types' => [
            'seize' => 'attack-seize.webp', 'abduct' => 'attack-abduct.webp',
            'plunder' => 'attack-plunder.webp'
        ],
        'resources' => [
            'silver' => 'resource-silver.webp', 'food' => 'resource-food.webp',
            'stone' => 'resource-stone.webp', 'weapons' => 'resource-weapons.webp',
            'runes' => 'resource-runes.webp', 'lore' => 'resource-lore.webp'
        ],
    ],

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
