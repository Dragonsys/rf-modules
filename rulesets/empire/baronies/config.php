<?php

declare(strict_types=1);

/**
 * Ruleset "baronies": Ashen Baronies. Its identity (key, name, tagline, family, version) is in ruleset.json; this file
 * holds every game number, one section each (RealmForge's docs/RULESETS.md and src/Rulesets/RulesetSchema.php). Its
 * wording is in lang/en.php; its rules of its own (tech level, win points, ridges, coasts, tax drag, overrun, sun
 * flats and weather, army morale, missiles, guerrilla strikes) are in src/BaronyRuleset.php.
 *
 * A turn stands for one year of the barony. The rules and their ratios follow the 1990s door game this remakes, as
 * recorded by playing it; every name and line of text is new. People are counted in tens of thousands. What I could
 * not record from the original (the bomber, carrier and missile numbers, the raider gangs, the bank and the shared
 * tax, the weather) is balance, marked as such below, for the first test round to correct.
 */

// A raider gang: what it starts with, what it gains each day (every 24 hours) and its cap, and how it strikes (it keeps
// half of what it takes).
$camp = static fn(array $start, array $refill, array $cap, array $strike): array =>
    $start + ['refill' => ['every' => 24] + $refill, 'cap' => $cap, 'strike' => $strike + ['keep' => 0.5]];

// A covert op: spies sent for gold, at no turns, on an enemy unless said otherwise, and $daily times a day
// (0: no limit).
$op = static fn(int $gold, float $difficulty, array $effect, int $daily = 3, string $target = 'enemy'): array =>
    ['family' => 'covert', 'agent' => 'spy', 'cost' => ['gold' => $gold], 'difficulty' => $difficulty,
        'target' => $target, 'turns' => 0] + $effect + ($daily > 0 ? ['daily' => $daily] : []);

return [
    'turn_model' => 'DailyTurns',
    // 8 turns a day with no banking: a turn not taken that day is lost. Protection for the first 20.
    'pace' => [
        'turns_per_day' => 8,
        'max_turns' => 8,
        'start_turns' => 8,
        'protection_turns' => 20,
    ],

    // Gold pays for everything; 5% of the rations spoil each year (tech cuts that, see `tech`). Tech points raise the
    // barony's tech level (src/BaronyRuleset.php). Win points are what a battle won for land earns (`win_points`) and
    // count in the score. Tech, win points and the gold in the bank (deposits) are safe: no attack takes them and no op
    // steals them; win points and deposits stay off the markets and out of trade deals too.
    'resources' => [
        'gold' => ['start' => 2000, 'role' => 'money'],
        'food' => ['start' => 1000, 'role' => 'food', 'decay' => 0.05],
        'tech' => ['start' => 0, 'safe' => true],
        'deposits' => ['start' => 0, 'safe' => true, 'trade' => false],
        'wins' => ['start' => 0, 'safe' => true, 'trade' => false],
    ],

    // What each baron sets for the barony (RealmForge 0.2, docs/RULESETS.md "empire_settings"): whole percents of what
    // a kind of region makes, the rest going to gold. Foundries start at 15% to each kind of troop (the original's
    // split) and river valleys at a fifth of their harvest as rations.
    'empire_settings' => [
        'foundry_mix' => ['kind' => 'shares', 'targets' => ['infantry', 'jet', 'turret', 'tank'], 'rest' => 'gold',
            'start' => ['infantry' => 15, 'jet' => 15, 'turret' => 15, 'tank' => 15]],
        'river_mix' => ['kind' => 'shares', 'targets' => ['food'], 'rest' => 'gold', 'start' => ['food' => 20]],
    ],

    // Popular support and the army's morale, each 0 to 100 and drifting back to 100 by 20 a year. Hunger and unpaid
    // upkeep push them down (unpaid troops lose heart faster); a feast and a bounty (ruleset_actions) lift them.
    // Support sets the ladder below; morale sets how hard the troops fight (army_morale).
    'meters' => [
        'support' => ['start' => 100, 'min' => 0, 'max' => 100, 'toward' => 100, 'drift' => 20,
            'hungry' => -45, 'unpaid' => -45],
        'morale' => ['start' => 100, 'min' => 0, 'max' => 100, 'toward' => 100, 'drift' => 20,
            'hungry' => -40, 'unpaid' => -60],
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
            // sun flats swing with the weather (weather_output)
            'desert' => ['start' => 5, 'housing' => 1000, 'produces' => ['gold' => 4390], 'upkeep' => ['gold' => 913]],
            'farm' => ['start' => 2, 'housing' => 1000, 'produces' => ['food' => 301], 'upkeep' => ['gold' => 913]],
            // a river valley is a farm or a mine, as the baron sets it (river_mix): all gold is 3,125 and all rations
            // 750; at the starting fifth in rations it makes 2,500 gold and 150 rations, as the fixed split did (balance not recorded)
            'river' => ['start' => 0, 'housing' => 1000, 'produces' => ['gold' => 3125, 'food' => 750],
                'mix' => 'river_mix', 'upkeep' => ['gold' => 913]],
            // a foundry's output is split as the baron sets (foundry_mix): at the starting 15% to each kind of troop
            // it makes 250 gold, 4.74 infantry, 3.4 jets, 3.13 turrets and 0.93 tanks
            'foundry' => ['start' => 0, 'housing' => 1000, 'produces' => ['gold' => 625, 'infantry' => 31.6,
                'jet' => 22.667, 'turret' => 20.867, 'tank' => 6.2], 'mix' => 'foundry_mix',
                'upkeep' => ['gold' => 913]],
            'city' => ['start' => 0, 'housing' => 3000, 'upkeep' => ['gold' => 913]],
            'lab' => ['start' => 0, 'housing' => 1000, 'produces' => ['tech' => 1], 'upkeep' => ['gold' => 913]],
            // land a missile has laid waste: it shelters and makes nothing, costs nothing to hold, can't be bought
            // or settled, and is cleared back into a kind of region by the clear_waste action
            'waste' => ['start' => 0, 'housing' => 0, 'settle' => false],
        ],
        // The wasteland market opens with 2,000 regions and gains 2,500 a day, up to 10,000. A region costs 917 gold
        // plus 33 for each one the buyer holds (1,412 at 15). Each baron may buy 150 a day (UTC), so barons who come
        // once a day get their share as surely as those who come every hour; a protected newcomer may always buy 300
        // in all. The stock, the refill and the daily share are balance, not recorded: in a played test round a fixed
        // 1,000 a day went to whoever came back most often, and a baron who played once a day got next to nothing.
        'market' => [
            'stock' => 2000,
            'max_stock' => 10000,
            'refill_per_day' => 2500,
            'price' => 917,
            'price_per_acre' => 33,
            'max_per_turn' => 150,
            'window_minutes' => 1440,
            'starter_acres' => 300,
        ],
    ],

    // Rules of the barony's own (src/BaronyRuleset.php):
    // - ore ridges speed the foundries: +1% troops for each 1% of the land they cover, up to +25%;
    // - the tech level is counted per land, not as a raw total: a barony of `land_basis` regions (50) has a level equal
    //   to its tech points, a larger one proportionally less and a smaller one more. Each level point raises output,
    //   tithes, attack and defence by 0.05%, cuts upkeep by 0.025% and cuts the spoilage of the rations by 0.05%, up to
    //   1,000 points (+50%, -25% and -50%: the most tech does is halve the spoilage). The spoilage cut and the basis of
    //   50 (the original's is unknown; in a test round 15 left big baronies with almost no tech, 100 capped it) are balance;
    // - win points: a battle won for land earns the points listed under `win_points` (assault 40, strike 20, siege 50)
    //   for every `per_regions` (2) regions the target held, so a win counts as much as the regions it takes (in a played test
    //   round, at 5, the warlord's win points came to under 2% of a score made mostly of troops).
    //   A repeat on the same target cuts them like the land taken (half, then a quarter); each counts one in the
    //   score. Balance, not recorded;
    // - salt coasts live on visitors, so their gold falls with support: 100%, 70%, 40%, 10% down the ladder;
    // - a tithe above 15% slows growth by 4% of its rate for each point (none at all from 40%);
    // - sun flats make more or less as the weather runs (the events below): 1.0 is their whole weight on the weather's
    //   bonus, so a +30% heatwave gives +30% (balance, not recorded);
    // - the army fights at half strength with no morale and full strength with all of it (army_morale);
    // - a guerrilla band hits harder for each troop per region the target keeps, 1% more for each, up to double;
    // - missiles (attack types with no battle) do the damage listed here, each number a multiple of the attack type's
    //   `share`: land (turned into the land type it `becomes`), people, and resources; `effects` are timed, on the
    //   attacker (a sanction) or the defender. Balance, not recorded.
    // - a target's turrets can shoot a missile down: 2% for each turret per region, up to 50% (interception).
    'region_bonuses' => [
        'ridge' => ['modifiers' => ['troops' => 1.0], 'max_share' => 0.25],
    ],
    'tech' => [
        'resource' => 'tech',
        'per_point' => 0.0005,
        'max_points' => 1000,
        'land_basis' => 50,
        'modifiers' => ['production' => 1.0, 'income' => 1.0, 'attack' => 1.0, 'defence' => 1.0, 'upkeep' => -0.5,
            'decay' => -1.0],
    ],
    'win_points' => [
        'resource' => 'wins',
        'types' => ['assault' => 40, 'strike' => 20, 'siege' => 50],
        'per_regions' => 2,
    ],
    'support_output' => ['coast' => [1.0, 0.7, 0.4, 0.1]],
    'tax_drag' => ['above' => 15, 'growth_per_point' => 0.04],
    'weather_output' => ['desert' => 1.0],
    'army_morale' => ['meter' => 'morale', 'floor' => 0.5],
    'army_scaling' => ['guerrilla' => ['per_region' => 0.01, 'max' => 2.0]],
    'missiles' => [
        // lays 8% of the target's regions to waste and kills 10% of its people; the world condemns the launch
        'cinder' => ['land' => ['share' => 1.0, 'becomes' => 'waste'], 'people' => 1.25,
            'effects' => [['side' => 'attacker', 'modifier' => 'income', 'value' => 0.9, 'minutes' => 1440]]],
        // kills 15% of the target's people and nothing else
        'venom' => ['people' => 1.0],
        // spoils 40% of the target's rations, kills 5% of its people and halves its growth for a day
        'blight' => ['resources' => ['food' => 1.0], 'people' => 0.125,
            'effects' => [['side' => 'defender', 'modifier' => 'growth', 'value' => 0.5, 'minutes' => 1440]]],
    ],
    'interception' => ['unit' => 'turret', 'rate' => 0.02, 'max' => 0.5],

    // Troops sell back for a third of their price. Infantry are cheap and eat the most; jets only attack, turrets only
    // defend, tanks do both and cost little to keep. Bombers hit hardest but fly only as far as carriers take them
    // (one carrier for every 5; the rest stay out of the battle); a carrier has no attack of its own. Missiles are
    // used up when launched and never sell back or go to an ally's defence; the arms market sells only so many a day
    // to the whole round (military). The bomber, carrier and missile numbers are balance, not recorded.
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
        'bomber' => ['cost' => ['gold' => 1100], 'upkeep' => ['gold' => 1.5], 'food' => 0.002, 'attack' => 6,
            'defence' => 0, 'sell' => 0.333, 'escort' => ['unit' => 'carrier', 'per' => 5]],
        'carrier' => ['cost' => ['gold' => 2800], 'upkeep' => ['gold' => 1], 'food' => 0.004, 'attack' => 0,
            'defence' => 2, 'sell' => 0.333],
        'cinder_missile' => ['cost' => ['gold' => 120000], 'upkeep' => ['gold' => 20], 'food' => 0, 'attack' => 0,
            'defence' => 0, 'sell' => 0, 'lends' => false],
        'venom_missile' => ['cost' => ['gold' => 60000], 'upkeep' => ['gold' => 10], 'food' => 0, 'attack' => 0,
            'defence' => 0, 'sell' => 0, 'lends' => false],
        'blight_missile' => ['cost' => ['gold' => 60000], 'upkeep' => ['gold' => 10], 'food' => 0, 'attack' => 0,
            'defence' => 0, 'sell' => 0, 'lends' => false],
    ],

    // The arms market: the most of each missile that the whole round may train in a day (UTC); the rest are unlimited.
    'military' => ['market' => ['cinder_missile' => 20, 'venom_missile' => 40, 'blight_missile' => 40]],

    // Attacks, none costing a turn. Three styles of battle: an assault takes a fifth of the regions; a strike hits
    // harder for half the land and is over once either side has lost a tenth of its troops; a siege fights weaker for
    // more and goes on until a fifth are lost. A guerrilla band of infantry slips past turrets and jets, fights
    // only infantry and tanks, hits harder against a big army (army_scaling) and carries off 5% of the target's
    // gold and rations. Raids on the gangs (target raiders) take half their loot and land, even under protection.
    // Missiles need no battle and are used up (consumes); they cost no attack slot but are capped each day.
    'attack_types' => [
        'assault' => ['attackers' => ['infantry', 'jet', 'tank', 'bomber', 'carrier'], 'defenders' => 'all',
            'takes' => 'land', 'share' => 0.2, 'turns' => 0],
        'strike' => ['attackers' => ['infantry', 'jet', 'tank', 'bomber', 'carrier'], 'defenders' => 'all',
            'bonus' => 1.1, 'takes' => 'land', 'share' => 0.1, 'turns' => 0, 'retreat' => 0.1],
        'siege' => ['attackers' => ['infantry', 'jet', 'tank', 'bomber', 'carrier'], 'defenders' => 'all',
            'bonus' => 0.85, 'takes' => 'land', 'share' => 0.25, 'turns' => 0, 'retreat' => 0.2],
        'guerrilla' => ['attackers' => ['infantry'], 'defenders' => ['infantry', 'tank'], 'takes' => 'resources',
            'share' => 0.05, 'turns' => 0, 'retreat' => 0.1],
        'hunt' => ['target' => 'raiders', 'attackers' => ['infantry', 'jet', 'tank', 'bomber', 'carrier'],
            'defenders' => 'all', 'takes' => 'loot', 'share' => 0.5, 'turns' => 0, 'in_protection' => true],
        'cinder' => ['battle' => false, 'takes' => 'none', 'share' => 0.08, 'turns' => 0,
            'consumes' => ['cinder_missile' => 1], 'daily' => 1, 'counts' => false],
        'venom' => ['battle' => false, 'takes' => 'none', 'share' => 0.15, 'turns' => 0,
            'consumes' => ['venom_missile' => 1], 'daily' => 2, 'counts' => false],
        'blight' => ['battle' => false, 'takes' => 'none', 'share' => 0.4, 'turns' => 0,
            'consumes' => ['blight_missile' => 1], 'daily' => 2, 'counts' => false],
    ],

    // A battle goes on, round after round (about 5% of each side's troops a round at even strength), until either side
    // has lost 15% of the troops it started with: 3 rounds at even strength. 10 attacks a day; a barony takes at most
    // 3 hits a day; repeats on the same target take half as much; the target needs 30% of your score, or a won battle takes
    // nothing (src/BaronyRuleset.php: the engine lifts the range at war, and every attack here needs one). How the army
    // fights is its morale (army_morale), not the ladder.
    //
    // Group attacks (RealmForge 0.6, docs/RULESETS.md#group-attacks): the barons of a compact, up to the five it holds,
    // pool their troops in one assault, strike or siege (the guerrilla band, the hunt and the missiles stay a baron's own).
    // The compact has three hours to add troops to a group, and it fights when the time is up or its opener sends it
    // early. Each baron keeps three quarters of its share of the spoils, and the target loses all of what is taken.
    // The window and the share are balance, not recorded.
    'combat' => [
        'retreat' => 0.15,
        'luck' => [0.85, 1.15],
        'loss_rate' => 0.05,
        'turns' => 0,
        'max_attacks' => 10,
        'max_hits' => 3,
        'repeat_gain' => 0.5,
        'min_score_ratio' => 0.3,
        'group' => ['enabled' => true, 'types' => ['assault', 'strike', 'siege'], 'window_minutes' => 180, 'share' => 0.75],
    ],

    // Raider gangs, owned by no baron (RealmForge 0.3, "raiders"): they sit with loot and land, which a raid (hunt)
    // takes half of, gain troops, loot and land every day up to a cap, and each daily run may strike a baron out of
    // protection (3 to 10% of its gold and rations, never what is safe) in an assault, harder at the last baron to
    // raid them. What they keep as loot makes them worth raiding in turn. Balance, not recorded.
    'raiders' => ['camps' => [
        'ashgang' => $camp(
            ['units' => ['infantry' => 200, 'jet' => 20], 'loot' => ['gold' => 12000, 'food' => 3000],
                'land' => ['ridge' => 2, 'desert' => 1]],
            ['units' => ['infantry' => 40, 'jet' => 4], 'loot' => ['gold' => 2500, 'food' => 600],
                'land' => ['desert' => 1]],
            ['units' => ['infantry' => 600, 'jet' => 60], 'loot' => ['gold' => 40000, 'food' => 10000],
                'land' => ['ridge' => 6, 'desert' => 4]],
            ['attack' => 'assault', 'chance' => 0.1, 'share' => 0.03, 'grudge' => 0.4, 'grow' => 0.03],
        ),
        'dustriders' => $camp(
            ['units' => ['infantry' => 500, 'jet' => 120, 'tank' => 10], 'loot' => ['gold' => 40000, 'food' => 8000],
                'land' => ['coast' => 3, 'desert' => 3]],
            ['units' => ['infantry' => 80, 'jet' => 20, 'tank' => 2], 'loot' => ['gold' => 8000, 'food' => 1500],
                'land' => ['coast' => 1]],
            ['units' => ['infantry' => 1500, 'jet' => 360, 'tank' => 30], 'loot' => ['gold' => 120000, 'food' => 24000],
                'land' => ['coast' => 8, 'desert' => 8]],
            ['attack' => 'assault', 'chance' => 0.12, 'share' => 0.05, 'grudge' => 0.4, 'grow' => 0.03],
        ),
        'ironwarband' => $camp(
            ['units' => ['infantry' => 1200, 'tank' => 60, 'turret' => 100],
                'loot' => ['gold' => 120000, 'food' => 20000],
                'land' => ['ridge' => 5, 'foundry' => 3]],
            ['units' => ['infantry' => 150, 'tank' => 8, 'turret' => 10], 'loot' => ['gold' => 20000, 'food' => 3000],
                'land' => ['ridge' => 1]],
            ['units' => ['infantry' => 4000, 'tank' => 200, 'turret' => 300],
                'loot' => ['gold' => 360000, 'food' => 60000],
                'land' => ['ridge' => 12, 'foundry' => 8]],
            ['attack' => 'strike', 'chance' => 0.15, 'share' => 0.1, 'grudge' => 0.5, 'grow' => 0.02],
        ),
    ]],

    // Covert operations cost gold, not turns. Success: your spies per acre over the target's, times a roll, must reach
    // the difficulty; a failure loses a tenth of the spies sent and may expose you.
    'ops' => [
        'scout' => $op(5000, 0.5, ['effect' => 'reveal'], 0),
        'unrest' => $op(25000, 0.8, ['effect' => 'modifier', 'modifiers' => ['income' => 0.85, 'growth' => 0.5],
            'minutes' => 1440]),
        'desertion' => $op(80000, 1.0, ['effect' => 'destroy', 'destroys' => 'units', 'keys' => ['infantry'],
            'share' => 0.05]),
        'dread' => $op(80000, 1.0, ['effect' => 'modifier', 'modifiers' => ['attack' => 0.85, 'defence' => 0.85],
            'minutes' => 1440]),
        'sabotage' => $op(100000, 1.2, ['effect' => 'destroy', 'destroys' => 'resources', 'keys' => ['food', 'gold'],
            'share' => 0.05]),
        // sees a gang's troops, loot and land (a gang has no spies of its own to outmatch yours)
        'scout_camp' => $op(3000, 0.5, ['effect' => 'reveal'], 0, 'raiders'),
    ],

    // What a baron pays for with gold rather than turns (ruleset_actions, RealmForge 0.2): a feast lifts support and a
    // bounty lifts morale by 10 points for 10,000 gold, up to 10 at a time; clearing waste turns a region of it back
    // into any kind of region for 500 gold, up to 500 at a time. Balance, not recorded.
    'ruleset_actions' => [
        'feast' => ['params' => ['amount'], 'max_amount' => 10, 'turns' => 0, 'cost' => ['gold' => 10000],
            'meters' => ['support' => 10]],
        'bounty' => ['params' => ['amount'], 'max_amount' => 10, 'turns' => 0, 'cost' => ['gold' => 10000],
            'meters' => ['morale' => 10]],
        'clear_waste' => ['params' => ['item', 'amount'], 'items' => ['coast', 'ridge', 'desert', 'farm', 'river',
            'foundry', 'city', 'lab'], 'max_amount' => 500, 'turns' => 0, 'cost' => ['gold' => 500],
            'convert' => ['from' => 'waste', 'to' => 'item', 'acres' => 1]],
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

    // The common fund and the bank (RealmForge 0.3, "pools", "shared_tax" and "bank"). 5% of every baron's tithes goes
    // into the common fund (the rate drifts between 2% and 8% a day); each day half the fund is shared out evenly among
    // the barons. The bank turns gold into safe deposits (1% each way), pays 1% a day on them (up to 50,000 a
    // payment), and sells a three-day bond paying 8% at the end, rising 0.5 points for each 100,000 in the fund (up to
    // 12%): gold put in a bond is out of every raider's reach too. Balance, not recorded.
    'pools' => ['commons' => ['resource' => 'gold', 'start' => 0]],
    'shared_tax' => ['pool' => 'commons', 'of' => 'income', 'rate' => 0.05, 'min' => 0.02, 'max' => 0.08, 'drift' => 0.01,
        'payout' => 0.5, 'weight' => 'equal'],
    'bank' => [
        'accounts' => ['savings' => ['from' => 'gold', 'to' => 'deposits', 'rate' => 1, 'fee' => 0.01]],
        'interest' => ['deposits' => ['rate' => 0.01, 'every' => 24, 'cap' => 50000]],
        'holdings' => ['bond' => ['resource' => 'gold', 'term' => 3, 'rate' => 0.08,
            'floats' => ['pool' => 'commons', 'per' => 100000, 'step' => 0.005, 'min' => 0.05, 'max' => 0.12]]],
    ],

    // The moneylender module (modules/empire/moneylender, module API 2), if the server installs it: loans in gold, at
    // most 100,000 owed, and ten moves a day. A barony's score is small beside its gold (about 1,700 at the start), so
    // the module's credit_share setting wants about 2,000% here. Balance, not recorded.
    'modules' => [
        'moneylender' => ['resource' => 'gold', 'max_stake' => 100000, 'daily' => 10, 'allow' => ['gold', 'notice']],
    ],

    // The weather (RealmForge 0.4, "events"): a few times a week it turns, for every baron at once, for a day. It acts
    // through the +weather bonus, which only sun flats read (weather_output). The odds balance: over a week the weather
    // averages out. Balance, not recorded.
    'events' => [
        'year_days' => 7,
        'per_year' => 3,
        'list' => [
            'heatwave' => ['weight' => 2, 'effects' => ['modifiers' => ['+weather' => 0.3], 'hours' => 24]],
            'clear_skies' => ['weight' => 3, 'effects' => ['modifiers' => ['+weather' => 0.15], 'hours' => 24]],
            'overcast' => ['weight' => 3, 'effects' => ['modifiers' => ['+weather' => -0.15], 'hours' => 24]],
            'dust_storm' => ['weight' => 2, 'effects' => ['modifiers' => ['+weather' => -0.35], 'hours' => 24]],
        ],
    ],

    // Popular support, from best to worst, follows the support meter (meters): 90 and over is loyal, 60 and over
    // uneasy, 25 and over rioting, below that civil war. A year of hunger or of unpaid upkeep costs 45 points (a year
    // of both, 90), and each year gives back 20.
    'unrest' => ['levels' => ['loyal', 'uneasy', 'rioting', 'civil_war'], 'meter' => 'support',
        'thresholds' => [90, 60, 25]],

    // A barony with no land left (overrun) falls dead. A baron may also abdicate; either way a fresh barony may start
    // the next day, once a round.
    'defeat' => [
        'when' => [['measure' => 'land', 'at_most' => 0, 'state' => 'dead', 'reason' => 'overrun']],
        'abdicate' => 'dead',
        'restart' => ['allowed' => true, 'cooldown_hours' => 24],
    ],

    // Computer barons (RealmForge 0.6, docs/RULESETS.md#computer-players). The engine's strategy weighs 10,000 gold for a
    // feast or 500 for a region cleared as more than they give, so no hint could make it play them; src/BaronyStrategy.php
    // plays the feast, the bounty and clearing waste from the meters and the waste a baron has, and scouts a raider camp
    // before a raid. The engine's strategy does the rest, the war this game requires before an attack (diplomacy.require_war)
    // and the spies' ops included. They train infantry and turrets before the dearer troops.
    'computer' => [
        'strategy' => 'BaronyStrategy',
        'names' => [
            'players' => ['Cinder', 'Soot', 'Brack', 'Kiln', 'Tarn', 'Ashby', 'Slag', 'Dross', 'Harrow', 'Pitch'],
            'empires' => ['Ashfall Barony', 'Cinder Reach', 'Emberholt', 'Slagmoor', 'Kilnwick', 'Saltcoast Barony',
                'Ridgemark', 'Dross End', 'Greyfurnace'],
        ],
        'unit_order' => ['infantry', 'turret', 'tank'],
    ],

    'honours' => ['widest' => 'land', 'mightiest' => 'military', 'most_people' => 'population'],

    // Net worth: a region counts the most on its own, but a large army soon outweighs the land; each win point counts one.
    'score' => [
        'land' => 100,
        'population' => 0.01,
        'resources' => ['wins' => 1],
        'units' => ['infantry' => 1, 'jet' => 2, 'turret' => 2, 'tank' => 8, 'bomber' => 6, 'carrier' => 2],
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
    // WebP files in assets/ (the favicon is the logo as a 256 px PNG). Each sits beside the thing's name; a thing
    // with no entry shows its name alone.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'land_types' => ['coast' => 'land-coast.webp', 'ridge' => 'land-ridge.webp', 'desert' => 'land-desert.webp',
            'farm' => 'land-farm.webp', 'river' => 'land-river.webp', 'foundry' => 'land-foundry.webp',
            'city' => 'land-city.webp', 'lab' => 'land-lab.webp', 'waste' => 'land-waste.webp'],
        'units' => ['infantry' => 'unit-infantry.webp', 'jet' => 'unit-jet.webp', 'turret' => 'unit-turret.webp',
            'tank' => 'unit-tank.webp', 'spy' => 'unit-spy.webp', 'bomber' => 'unit-bomber.webp',
            'carrier' => 'unit-carrier.webp', 'cinder_missile' => 'unit-cinder-missile.webp',
            'venom_missile' => 'unit-venom-missile.webp', 'blight_missile' => 'unit-blight-missile.webp'],
        'ops' => ['scout' => 'op-scout.webp', 'unrest' => 'op-unrest.webp', 'desertion' => 'op-desertion.webp',
            'dread' => 'op-dread.webp', 'sabotage' => 'op-sabotage.webp', 'scout_camp' => 'op-scout-camp.webp'],
        'attack_types' => ['assault' => 'attack-assault.webp', 'strike' => 'attack-strike.webp',
            'siege' => 'attack-siege.webp', 'guerrilla' => 'attack-guerrilla.webp', 'hunt' => 'attack-hunt.webp',
            'cinder' => 'attack-cinder.webp', 'venom' => 'attack-venom.webp', 'blight' => 'attack-blight.webp'],
        'resources' => ['gold' => 'resource-gold.webp', 'food' => 'resource-food.webp', 'tech' => 'resource-tech.webp',
            'deposits' => 'resource-deposits.webp', 'wins' => 'resource-wins.webp'],
    ],
];
