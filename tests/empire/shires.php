<?php

declare(strict_types=1);

/**
 * Checks for the Shires of Arcady ruleset (rulesets/empire/shires) against a RealmForge checkout: the package loads, the first
 * days worked out by hand (matching the original's first three days), work days, income per head, tax and growth,
 * morale, learning, building on free acres, keeps, the attacks' damage, a day left unplayed, and that bad sections of
 * the shire's own are refused, and group attacks and nations (the settings, a pool's shares worked by hand, and computer lords
 * joining and voting).
 *
 *   php tests/empire/shires.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/shires.php';
require dirname(__DIR__) . '/lib/check.php';
require dirname(__DIR__) . '/lib/computer.php';
require dirname(__DIR__) . '/lib/group.php';
use RealmForge\Core\Rulesets;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Shires\ShiresRuleset;

$r = EmpireFamily::ruleset('shires', $dir);
$s = $r->newEmpire([]);
check('start', [$s->totalLand(), $s->population, $s->resources['silver'], $s->resources['grain'], $s->unrest, $s->taxRate],
    [100, 100, 1000, 50, 'fed', 15]);
check('start buildings and troops', [$s->buildings, $s->units, $r->freeAcres($s)],
    [['cottage' => 35, 'field' => 15, 'mine' => 5, 'market' => 5], ['militia' => 20], 40]);
check('start morale, income, room', [$r->morale($s), $r->incomePerHead($s), $r->capacity($s)], [100, 5.0, 175]);

// The original's first three days, by hand: two days scouting, one harvesting.
//  day 1: +10 acres; income per head 5 + 3% of (6.00 - 5) = 5.03; tax 100 x 5.03 x 15% = 75; 5 bushels eaten; +3 folk
//  day 2: +10 acres; ceiling 4.5 + 30 x 5/103 = 5.9563, income 5.0578; tax 103 x 5.0578 x 15% = 78;
//         103 x 0.05 = 5.15, rounded up to 6 eaten; +3 folk
//  day 3: 15 fields x 25 = 375 bushels; ceiling 5.9151, income 5.0835; tax 106 x 5.0835 x 15% = 81; 6 eaten; +3 folk
// The original showed 120 acres, 1,235 silver, 410 bushels, about 109 folk and 5.08 a head (it rounds food down).
$t = $r->tick($s, new TickContext('explore'))->state;
check('day 1', [$t->totalLand(), $t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [110, 1075, 45, 103, 5.03]);
$t = $r->tick($t, new TickContext('explore'))->state;
check('day 2', [$t->totalLand(), $t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [120, 1153, 39, 106, 5.0578]);
$report = $r->tick($t, new TickContext('harvest'));
$t = $report->state;
check('day 3 harvest', $report->params('produced'), ['target' => 'grain', 'amount' => 375]);
check('day 3', [$t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [1234, 408, 109, 5.0835]);
check('economy after 3 days', (int)round($t->population * $r->incomePerHead($t)), 554);   // the original's 554
// Digging: 5 mines x 50 = 250 silver, on top of the day's taxes
$dug = $r->tick($t, new TickContext('dig'))->state;
check('digging', $dug->resources['silver'] - $t->resources['silver'] > 250, true);

// Work days: fields and mines yield only on their own day
check('fields idle unless harvesting', [$r->modifier($s, 'production.grain', 'dig'), $r->modifier($s, 'production.grain'),
    $r->modifier($s, 'production.grain', 'harvest')], [0.0, 0.0, 1.0]);
check('mines idle unless digging', [$r->modifier($s, 'production.silver', 'harvest'), $r->modifier($s, 'production.silver', 'dig')],
    [0.0, 1.0]);
// Tax and growth: 4% slower growth for each point above 15%, none at 40%; quicker below
check('growth by tax', [$r->modifier($s->with(['taxRate' => 25]), 'growth'), $r->modifier($s->with(['taxRate' => 40]), 'growth'),
    $r->modifier($s->with(['taxRate' => 0]), 'growth')], [0.6, 0.0, 1.6]);
// Income per head: 20 markets for 100 folk lift the ceiling to 10.5
check('income ceiling', $r->incomeCeiling($s->with(['buildings' => ['market' => 20] + $s->buildings])), 10.5);

// Morale: 1% back a day, 6% on a rally day, never past 100; it scales attack and defence
$low = $s->with(['extra' => ['morale' => 80] + $s->extra]);
check('morale comes back', [$r->morale($r->tick($low, new TickContext('dig'))->state),
    $r->morale($r->tick($low, new TickContext('rally'))->state), $r->morale($r->tick($s, new TickContext('rally'))->state)],
    [81, 86, 100]);
check('morale in battle', [$r->modifier($low, 'attack'), $r->modifier($low, 'defence')], [0.8, 0.8]);

// Learning: a day of study is a point, worth 1%, up to 50%
$report = $r->tick($s, new TickContext('study_fields'));
check('studied', $report->params('studied'), ['area' => 'fields', 'percent' => 1.0]);
check('husbandry lifts the harvest', $r->modifier($report->state, 'production.grain', 'harvest'), 1.01);
$armed = $s->with(['extra' => ['learning' => ['arms' => 80, 'housing' => 10] + $s->extra['learning']] + $s->extra]);
check('armoury and building', [$r->modifier($armed, 'unit_cost'), $r->capacity($armed)], [0.5, 193]);

// Buildings need a free acre
check('room to build', $r->cannotBuild($s, 'keep'), null);
check('no room', $r->cannotBuild($s->with(['buildings' => ['cottage' => 75] + $s->buildings]), 'keep'), 'room');

// Keeps: defence rises 5 x their share of the acres, up to half again; they don't help against the special attacks
$walled = $s->with(['buildings' => ['keep' => 10] + $s->buildings]);
check('keeps', [$r->fortFactor($walled), $r->fortFactor($s->with(['buildings' => ['keep' => 30] + $s->buildings])),
    $r->modifier($walled, 'defence')], [1.5, 1.5, 1.5]);
check('keeps against assault and raid', [$r->attackPower('assault', 100.0, $s, $walled), $r->attackPower('raid', 100.0, $s, $walled)],
    [100.0, 150.0]);

// A won assault takes a tenth of the land and wrecks a tenth of each building on it; a raid wrecks markets and mines
$out = $r->battleOutcome('assault', ['won' => true], 0.1, $s, $s);
check('assault', [$out['attacker']->totalLand(), $out['defender']->totalLand(), $out['destroyed'], $r->freeAcres($out['attacker'])],
    [110, 90, ['cottage' => 3, 'field' => 1], 50]);
$rich = $s->with(['buildings' => ['market' => 20, 'mine' => 30] + $s->buildings]);
$out = $r->battleOutcome('raid', ['won' => true], 0.1, $s, $rich);
check('raid', [$out['destroyed'], $out['defender']->totalLand()], [['market' => 2, 'mine' => 3], 100]);
check('lost raid', $r->battleOutcome('raid', ['won' => false], 0.1, $s, $rich)['destroyed'], []);
$out = $r->battleOutcome('bombard', ['won' => true], 0.1, $s, $walled);
check('bombard', $out['destroyed'], ['keep' => 1]);

// Hunger: a famine day leaves the shire hungry, a fed day settles it
$hungry = $r->tick($s->with(['resources' => ['grain' => 0] + $s->resources]), new TickContext('dig'))->state;
check('famine', $hungry->unrest, 'hungry');
check('fed again', $r->tick($hungry->with(['resources' => ['grain' => 100] + $hungry->resources]), new TickContext())->state->unrest,
    'fed');

// A day left unplayed harvests when the grain won't last a day, and digs otherwise
check('idle day', [$r->autoAction($s), $r->autoAction($s->with(['resources' => ['grain' => 4] + $s->resources]))], ['dig', 'harvest']);
if (method_exists($r, 'hasAutoplay')) {
    check('unplayed days played', $r->hasAutoplay(), true);
}

// Bad sections of the shire's own are refused
function refused(array $c): array { try { return ['accepted as ' . (new ShiresRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('shires', $dir);
unset($c['morale']);
check('missing section refused', refused($c), ['morale: is missing']);
$c = Rulesets::load('shires', $dir);
$c['workdays']['production.grain'] = 'plough';
$c['damage']['siege'] = ['tower'];
check('bad names refused', refused($c), ["the action 'plough' is not in actions", "the building 'tower' is not in buildings",
    "the attack type 'siege' is not in attack_types"]);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/shires/lang/en.php"), []);

[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', in_array('shires', array_keys($ok), true), true);
// Bonuses in force: the shire's standing rules are listed (not its workdays), and every modifier's parts multiply
// to its total. A 25% tax, 80% morale, 5 keeps, and learning in housing and arms.
$bonus = sourcesAddUp($r, $s->with(['taxRate' => 25, 'buildings' => ['keep' => 5] + $s->buildings,
    'extra' => ['morale' => 80, 'learning' => ['housing' => 2, 'arms' => 1]] + $s->extra]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['forts', 'learning:arms', 'learning:housing', 'morale', 'tax']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Abdicating and starting over, and idle shires cleared after 7 days
if (method_exists($r, 'defeat')) {
    $d = $r->defeat();
    check('defeat settings', [$d['abdicate'], $d['restart']['allowed'], $d['idle_days'], $d['idle_action'], $d['when']],
        ['dead', true, 7, 'delete', []]);
}

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, []);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'shires', "$dir/shires/lang/en.php", [
    'term.empire' => 'shire', 'term.empires' => 'shires', 'term.land' => 'land', 'term.acre' => 'acre',
    'term.alliance' => 'fellowship', 'term.treaty' => 'pact', 'term.leader' => 'warden',
    'page.my_empire' => 'My shire', 'page.found' => 'Settle your shire', 'page.war' => 'Raids',
    'page.diplomacy' => 'Pacts', 'page.messages' => 'Letters', 'page.rankings' => 'Shire roll',
    'page.news' => 'The crier', 'page.hall_of_fame' => 'Hall of Stewards'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/shires/lang/en.php", 'meadow:humanist hearthside:humanist / meadow'), []);

// Computer lords (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and
// where the engine has the strategy, a lord spends its days on the harvest the hints value most.
$cfg = Rulesets::load('shires', $dir);
computerNameChecks($cfg);
if (computerEngine($r)) {
    check('computer lords spend most of their days on the harvest', computerFavourite($r, 20, ['silver' => 6000, 'grain' => 250]), 'harvest');
}


// The war before an attack and the ops of the informers, which the engine's own strategy plays (the game has no strategy class
// of its own), in states built the way GET /api/v1/me shows them.
if (computerEngine($r)) {
    $strategy = new \RealmForge\Engine\Computer\EmpireStrategy($r);
    check('computer strategy: the config names no class, so the engine\'s own strategy plays', isset($cfg['computer']['strategy']), false);
    $lord = static fn (array $units): array => ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 20,
        'resources' => ['silver' => 5000000, 'grain' => 100000], 'meters' => [], 'units' => $units, 'population' => 10000, 'score' => 5000,
        'protected_turns' => 0], 'modifiers' => ['totals' => []]];
    $wire = ['turns' => ['action', 'times'], 'act' => ['action', 'target', 'item', 'amount'], 'cast' => [], 'attack' => [], 'declare_war' => [], 'train' => [], 'build' => []];
    $sweep = static fn (array $units): array => computerSweep($strategy, $lord($units), computerRivals([3002, 3003, 3004], land: 100), ['wire' => $wire]);
    $army = ['militia' => 500, 'bowman' => 200, 'lancer' => 50, 'informer' => 5];
    $casts = computerMoves($sweep($army), 'cast');
    computerWarChecks($strategy, $lord($army), $wire, 'a lord');
    check('a lord with informers casts ops, only ones the game has, with a rival for each (all are against an enemy)', [count($casts) > 0,
        array_values(array_filter($casts, static fn (array $m): bool => !isset($r->ops()[$m[1]['op']]) || !isset($m[1]['target'])))], [true, []]);
    check('...and one with none casts none', computerCount($sweep(['militia' => 500]), 'cast'), 0);
}

// Group attacks and nations (RealmForge 0.6, docs/RULESETS.md#group-attacks and #nations): up to five shires of a fellowship pool
// their troops, on a shire or on a whole rival fellowship, and a fellowship elects its warden and sets wars and pacts with the others.
if (groupEngine()) {
    groupSettingChecks('shires', $r, $dir, ['enabled' => true, 'types' => null, 'window_minutes' => 240, 'min_members' => 2, 'max_members' => 5,
        'partners' => false, 'nations' => true, 'nation_target' => 'strongest', 'share' => 0.7, 'turns' => null, 'launch_early' => true,
        'cancel' => true], ['assault', 'raid', 'harry', 'burn', 'bombard'], null, refused(...));
    check('group attacks: every kind of attack can be grouped, the two days of each paid on joining', array_map(
        static fn(array $t): int => $t['turns'], $r->attackTypes()), ['assault' => 2, 'raid' => 2, 'harry' => 2, 'burn' => 2, 'bombard' => 2]);
    // A pool by hand: A commits 20 militia (2 each) and 30 lancers (6 each), B 10 lancers, on a rival of 500 acres whose assault takes
    // 50 of them. Strength 220 and 60 of 280; the pool loses 5 militia and 4 lancers.
    $group = groupService($r);
    $pool = ['a' => ['militia' => 20, 'lancer' => 30], 'b' => ['lancer' => 10]];
    check('group strength by committed attack', [$group->strength($pool['a']), $group->strength($pool['b'])], [220.0, 60.0]);
    check('the pool\'s losses follow what each committed', \RealmForge\Engine\GroupAttackService::spread(['militia' => 5, 'lancer' => 4], $pool),
        ['a' => ['militia' => 5, 'lancer' => 3], 'b' => ['lancer' => 1]]);
    $won = $r->battleOutcome('assault', ['won' => true], 0.1, $s->with(['land' => ['acres' => 500]]), $s->with(['land' => ['acres' => 500]]));
    check('the spoils split by strength, at seven tenths', [$won['gains'], groupSplit($won['gains'], ['a' => 220.0, 'b' => 60.0], 0.7)],
        [['acres' => 50], ['a' => ['acres' => 27], 'b' => ['acres' => 7]]]);
    groupComputerChecks('shires', $r, new \RealmForge\Engine\Computer\EmpireStrategy($r), ['militia' => 500, 'bowman' => 200, 'lancer' => 50, 'informer' => 5], 'assault', 20, 2);

    check('nations: the warden is the fellowship\'s elected leader, for a week', $r->nations(), ['enabled' => true, 'leader_title' => null,
        'election' => 'vote', 'term_hours' => 168, 'vote_hours' => 24, 'win' => 'plurality', 'tie' => 'incumbent', 'no_confidence' => 0.5,
        'relations' => true]);
    $nations = static function (array $changes) use ($dir): array {
        $c = Rulesets::load('shires', $dir);
        $c['diplomacy']['nations'] = $changes + $c['diplomacy']['nations'];
        return refused($c);
    };
    check('nations: an election that is neither founder nor vote is refused', $nations(['election' => 'lots']),
        ['diplomacy.nations.election must be one of founder, vote']);
    check('nations: a win, a tie, a vote of no confidence and a term that make no sense are refused', [count($nations(['win' => 'unanimous'])),
        count($nations(['tie' => 'coin'])), count($nations(['no_confidence' => 1.5])), count($nations(['term_hours' => 0])),
        count($nations(['leader_title' => str_repeat('w', 33)])), count($nations(['moat' => true]))], [1, 1, 1, 1, 1, 1]);
    nationComputerChecks('shires', $r, 'warden');
}

finish();
