<?php

declare(strict_types=1);

/**
 * Ruleset "seventh": Seventh Day. Its identity (key, name, tagline, family, version, class) is in ruleset.json; this file
 * holds every game number (RealmForge's docs/RULESETS.md and docs/REALMFORGE_PLAN.md). The engine's sections set the pace
 * (ten actions a day), the three stores, the actions and what ends a god's game or the round; the `seventh` section,
 * checked by SeventhRuleset, holds every number of the gods' own rules. The numbers are this game's own.
 */
return [
    // DailyTurns, ContinuousWithActions or WorldCalendar (RealmForge's docs/REALMFORGE_PLAN.md#turn-models)
    'turn_model' => 'DailyTurns',

    // Ten actions a day, nothing kept overnight and no economy tick (there is no economy): the day's ten arrive at
    // midnight UTC, and the nightly run, which a clock without a tick needs, changes nothing.
    'pace' => [
        'turns_per_day' => 10,
        'max_turns' => 10,
        'start_turns' => 10,
        'protection_turns' => 0,
        'clock' => ['refill_hour' => 0, 'bank' => false, 'tick' => false, 'unit' => 'turns'],
    ],
    'nightly' => ['hour' => 0],

    // Followers are the score and the strength of a god. The engine wants one resource to be the money: it is followers,
    // which nothing here spends or trades. A god starts with 250 followers, a full 100 energy and 1 respect.
    'resources' => [
        'followers' => ['start' => 250, 'role' => 'money'],
        'energy' => ['start' => 100, 'trade' => false],
        'respect' => ['start' => 1, 'trade' => false],
    ],

    'score' => ['resources' => ['followers' => 1]],

    // Every action costs one of the day's ten; what else it costs is worked out in SeventhRuleset (a miracle's energy
    // depends on its tier). The miracle's items are the 25 tiers in order, which `seventh.miracles` below repeats.
    'ruleset_actions' => [
        'rest' => ['turns' => 1],
        'devise' => ['turns' => 1],
        'miracle' => ['params' => ['target', 'item'], 'turns' => 1, 'items' => [
            'breeze', 'dew', 'sunbeam', 'fireflies', 'blossom', 'rain', 'rainbow', 'spring', 'stones', 'harvest', 'thunder',
            'aurora', 'stars', 'tide', 'mist', 'quake', 'bloom', 'geyser', 'mountain', 'comet', 'eclipse', 'tree', 'light',
            'sky', 'dawn',
        ]],
        'enemy' => ['params' => ['target'], 'turns' => 1],
        'ally' => ['params' => ['target'], 'turns' => 1],
        'work' => ['params' => ['target'], 'turns' => 1],
        'respect' => ['params' => ['target'], 'turns' => 1],
        'banish' => ['params' => ['target'], 'turns' => 1],
        'end' => ['params' => ['target'], 'turns' => 1],
    ],

    // A god a miracle strikes down, or whose banishing of another fails, is out of play. The first may start again with
    // 100 followers and the second with 1,000 (SeventhRuleset::restartState(): both keep their energy, miracles, enemies
    // and ally; a god that was ended for good may not), as often as it falls, and unprotected. An idle god falls after two
    // weeks and may start again too.
    'defeat' => [
        'restart' => ['allowed' => true, 'max' => 1000, 'protection' => false],
        'idle_days' => 14,
        'idle_action' => 'dead',
    ],

    // When two gods are left a final battle is fought (SeventhRuleset::fewRemain() and daily()); a round that began with
    // fewer than two gods never ends this way. Computer gods stop at three, and a round does not always get down to two, so
    // `days_left` (RealmForge 0.7) asks fewRemain() every day in the last four days of a round that has an end date,
    // however many gods are in play: with three or more it starts the final battle between the two strongest, who fight it
    // for `seventh.final.days` days (three). The daily run is at midnight UTC, so one day more than the battle's days gives it
    // room to finish before the end date, and the setting must be above them. The other gods stay in play and play on, but may not work a miracle
    // on, banish or end a god in the battle. Joining closes once the round has had five gods and fewer than five are
    // left. A god founded after the third day is a late joiner, who starts with the number of followers set in `seventh.late`.
    'round' => [
        'end' => ['remaining' => 2, 'days_left' => 4],
        'join' => ['close_below' => 5, 'late' => ['after_day' => 3]],
    ],

    // Computer gods (RealmForge 0.6, docs/RULESETS.md#computer-players). src/SeventhStrategy.php plays every action of the
    // game with a god's judgment, from the god's own state (its miracles and peak, its enemies, its ally and the day it
    // worked with it, the respect it has shown) and the rankings' respect, miracles and final-battle day: devising, an ally and a day's work
    // with it, an enemy, respect, miracles and rests, and banishing and ending a god when the odds are good. Every personality
    // names an ally (the gods pair off by their numbers, so two computer gods name each other), the enemies go in the order of
    // their strength and the bows in the same order, so the game is not asked for what it has just refused, and a god that was
    // ended for good, which may not start again, plays nothing. During the final battle a god outside it aims no miracle, banishing
    // or ending at the two fighting it, and one in it aims them only at the other. It never plays what could end the round: banishing, ending and a
    // miracle that could strike a god down are played only while enough gods are left that losing one does not bring the
    // round to its last two gods, which go to the final battle.
    // The hints below are for the engine's own strategy, which plays the actions blind and takes over if the class cannot be
    // loaded: each says what an action is worth, enemies and miracles go to a rival, allies, working together and respect go
    // to any god, and the game refuses what does not fit (a god that is not stronger, a pair that has not named each other).
    // Banishing and ending stay out, since the engine's strategy cannot count the gods that are left.
    'computer' => [
        'strategy' => 'SeventhStrategy',
        'names' => [
            'players' => ['Sunwake', 'Lumen', 'Nyx', 'Aurel', 'Vesper', 'Halcyon', 'Orrin', 'Selene', 'Thessaly', 'Iolo'],
            'empires' => ['Aurelion', 'Nyssa', 'Thalos', 'Veyra', 'Orumel', 'Selenith', 'Caldris', 'Ioleth', 'Mirabel the Bright'],
        ],
        // a god that never named an enemy would never work a miracle: every personality fights a little
        'personalities' => [
            'builder' => ['priorities' => ['attack' => 1]],
            'turtle' => ['priorities' => ['attack' => 1]],
        ],
        'actions' => [
            'banish' => ['never' => true],
            'end' => ['never' => true],
            'rest' => ['weight' => 3],
            'devise' => ['weight' => 4],
            'enemy' => ['target' => 'rival', 'weight' => 5],
            'miracle' => ['target' => 'rival', 'weight' => 4],
            'ally' => ['target' => 'any', 'weight' => 2],
            'work' => ['target' => 'any', 'weight' => 2],
            'respect' => ['target' => 'any', 'weight' => 2],
        ],
    ],

    // Gods have no alliances of the engine's kind, no aid and no market; they may write to each other. (Allies and
    // enemies are the gods' own: see `seventh`.)
    'diplomacy' => ['alliances' => false, 'aid' => false],
    'messages' => ['players' => true],

    // colours (RealmForge 0.4, docs/RULESETS.md#colours-and-themes): every theme uses the serif font; players pick one
    // on the Preferences page. Dawn (deep violet and gold) is the default; Morning is ivory and violet.
    'theme' => ['font' => 'serif'],
    'themes' => [
        'dawn' => ['colors' => ['bg' => '#1d1740', 'panel' => '#2b2358', 'line' => '#463b7d', 'text' => '#f6f0df',
            'muted' => '#b9b0d6', 'accent' => '#e8c15a', 'ok' => '#8fd0a8', 'bad' => '#ef7f76', 'warn' => '#e9a6a0']],
        'morning' => ['colors' => ['bg' => '#f6f0df', 'panel' => '#fffbf0', 'line' => '#ddd2b6', 'text' => '#1d1740',
            'muted' => '#625a85', 'accent' => '#5b3fa8', 'ok' => '#2e7a4f', 'bad' => '#b3261e', 'warn' => '#9a5a00']],
    ],
    'default_theme' => 'dawn',

    // pictures (RealmForge 0.5, docs/RULESETS.md#images), generated by Dragonsys from docs/images/seventh.md's prompts,
    // in assets/. Each sits beside the thing's name; the favicon is the logo as a 256 px PNG.
    'images' => [
        'logo' => 'logo.webp',
        'banner' => 'banner.webp',
        'favicon' => 'favicon.png',
        'resources' => ['followers' => 'resource-followers.webp', 'energy' => 'resource-energy.webp',
            'respect' => 'resource-respect.webp'],
    ],

    // The rankings (the faiths) show respect, miracles, the day of the final battle and followers, without the engine's Land and Population: gods
    // hold neither (RealmForge 0.5.0, docs/RULESETS.md).
    'rankings' => ['hide' => ['land', 'population']],

    // The gods' own rules: every number.
    'seventh' => [
        // energy: the most a god holds, and what resting restores
        'energy' => ['max' => 100, 'rest' => 25],
        // resting: followers grow by a roll of `growth` of what the god has, and by `flat`
        'rest' => ['growth' => [0.02, 0.04], 'flat' => 10],
        // devising: miracle n needs `price` x n x n followers; a god under `forget_below` of its peak forgets its top
        // miracle instead (and its peak starts again from what it has)
        'devise' => ['price' => 100, 'forget_below' => 0.5],
        // the 25 miracles, tier 1 to 25; named in lang as miracle.<key>
        'miracles' => [
            'breeze', 'dew', 'sunbeam', 'fireflies', 'blossom', 'rain', 'rainbow', 'spring', 'stones', 'harvest', 'thunder',
            'aurora', 'stars', 'tide', 'mist', 'quake', 'bloom', 'geyser', 'mountain', 'comet', 'eclipse', 'tree', 'light',
            'sky', 'dawn',
        ],
        // a miracle of tier n costs energy_base + energy_per_tier x n; its power is n x the square root of the caster's
        // followers x a roll of `luck`; the target loses that many followers, and the caster gains a share of what was
        // lost: `base` + `per_tier` x n
        'miracle' => ['energy_base' => 5, 'energy_per_tier' => 2, 'luck' => [0.8, 1.2], 'convert' => ['base' => 0.25, 'per_tier' => 0.01]],
        // a god's strength (banishing, and the final battle): followers x (1 + `respect` x respect + `miracle` x the
        // best miracle's tier)
        'strength' => ['respect' => 0.02, 'miracle' => 0.04],
        // the most enemies a god may declare
        'enemies' => ['max' => 10],
        // working with an ally: each of the two gains this share of its own followers, once a day
        'ally' => ['work' => 0.03],
        // showing respect to a stronger god: it gains `gain` respect, the one who shows it gains a `followers` share of
        // its own followers and is safe from the other's miracles for `hours`
        'respect' => ['gain' => 1, 'followers' => 0.02, 'hours' => 24],
        // banishing a god with fewer than `below` followers (and at least one): the chance is the god's strength against
        // the other's, kept within `chance`; a success gains a roll of `convert` of what the other had
        'banish' => ['below' => 100, 'chance' => [0.05, 0.95], 'convert' => [0.25, 0.5]],
        // ending a god with no followers left: the chance of it working
        'end' => ['chance' => 0.75],
        // starting again: followers and respect after being struck down, followers after Hell (the respect is the same)
        'restart' => ['followers' => 100, 'respect' => 1, 'hell' => 1000],
        // a late joiner's followers
        'late' => ['followers' => 100],
        // the final battle: `days` long; each day a god loses `loss` x 2 x (the other's strength / both strengths) x a roll
        // of `luck` of its followers
        'final' => ['days' => 3, 'loss' => 0.25, 'luck' => [0.9, 1.1]],
    ],
];
