<?php

declare(strict_types=1);

/**
 * Checks for The Glass Falcon ruleset (rulesets/empire/glassfalcon) against a RealmForge checkout: the package loads, a
 * month worked out by hand (with the quarter of the costs due at once), the workers hired and laid off, the peoples'
 * traits, the improvements one at a time on acres of housing land, the day's attacks, spells and books, approval and
 * its ladder, the Falcon's gaze, the army's quality, the uneven pacts, goods and troops on the road, the sellswords,
 * research, storage, training, the counting house, walls, that bad sections of the county's own are refused, and group
 * attacks (the settings, a pool's shares worked by hand, and computer rulers joining).
 *
 *   php tests/empire/glassfalcon.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/glassfalcon.php";
require dirname(__DIR__) . "/lib/check.php";
require dirname(__DIR__) . '/lib/computer.php';
require dirname(__DIR__) . '/lib/group.php';
require dirname(__DIR__) . '/lib/dice.php';
use RealmForge\Core\Random;
use RealmForge\Core\Rulesets;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\Limits;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Engine\World;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Glassfalcon\FalconRuleset;

/** What a tick produced, by target. */
function produced(TickReport $report): array
{
    $out = [];
    foreach ($report->events() as $e) {
        if ($e['event'] === 'produced') {
            $out[$e['params']['target']] = $e['params']['amount'];
        }
    }
    ksort($out);
    return $out;
}

$r = EmpireFamily::ruleset('glassfalcon', $dir);
check('twenty peoples', count($r->races()), 20);
$s = $r->newEmpire(['race' => 'human']);
check('start', [$s->totalLand(), $s->population, $s->resources['silver'], $s->units['levy'], $s->unrest],
    [100, 100, 15000, 100, 'uneasy']);
check('start workers', $s->workers, ['farmer' => 15, 'armourer' => 10, 'builder' => 20, 'alchemist' => 30,
    'merchant' => 5, 'scientist' => 10, 'druid' => 10]);
check('start skill', $s->skills, array_fill_keys(array_keys($s->workers), 7.0));
check('start meters', $s->meters, ['approval' => 50.0, 'quality' => 100.0]);
check('start room', $r->capacity($s), 200);
$autopay = $s->with(['autoPayDebt' => true]);

// One plain month, by hand (every worker at skill 7.0, so 0.7 of a share):
//  produce: grain 15 x 0.7 = 10.5 -> 11; arms 7; stone 14; silver 30 x 70 + 5 x 42 = 2,310; lore 7; runes 7
//  upkeep:  7 lore on 100 acres cuts upkeep by 0.07%: wages 1,500 + land 200 + levies 40 = 1,740 -> 1,739
//           a quarter is due at once (434.75 -> 435); silver 15,000 + 2,310 - 435 = 16,875, and 1,304 goes on the slate
//  feed:    (100 people + 100 levies) x 0.075 = 15; grain 2,000 + 11 - 15 = 1,996; 3% spoils (59.88 -> 60) = 1,936
//  grow:    10% of 100 = 10 (room for 200), who have no work until hired; approval 50 -> 52, still uneasy
$t = $r->tick($s, new TickContext())->state;
check('month silver', $t->resources['silver'], 16875);
check('month debt', $t->debt, ['silver' => 1304]);
check('month grain', $t->resources['food'], 1936);
check('month stone, arms, runes, lore', [$t->resources['stone'], $t->resources['weapons'], $t->resources['runes'],
    $t->resources['lore']], [214, 395, 31, 7]);
check('month people', $t->population, 110);
check('the new people have no work', [array_sum($t->workers), $t->population - array_sum($t->workers)], [100, 10]);
check('month approval', [$t->meters['approval'], $t->unrest], [52.0, 'uneasy']);
check('skill waits for the daily run', $t->skills['farmer'], 7.0);
// With auto-pay on the whole 1,739 is paid and nothing is owed: 17,310 - 1,739 = 15,571
$t = $r->tick($autopay, new TickContext())->state;
check('month silver with auto-pay', [$t->resources['silver'], $t->debt], [15571, []]);
// Owing from before, auto-pay clears it too: 1,000 owed and 1,739 due come out of 17,310
$t = $r->tick($autopay->with(['debt' => ['silver' => 1000]]), new TickContext())->state;
check('auto-pay clears old debt', [$t->resources['silver'], $t->debt], [15571 - 1000, []]);
// A quarter that can't be found: 15 farmers (225 wages) + land 200 + levies 40 = 465 and a quarter is 117 (116.25 up). With no
// silver and none made the quarter is missed: all 465 is debt, and approval gains 2 and loses 5 (50 -> 47)
$broke = $s->with(['resources' => ['silver' => 0] + $s->resources, 'workers' => ['farmer' => 15], 'skills' => ['farmer' => 7.0]]);
$t = $r->tick($broke, new TickContext())->state;
check('a missed quarter', [$t->resources['silver'], $t->debt, $t->meters['approval'], $t->unrest], [0, ['silver' => 465], 47.0, 'uneasy']);
// An almshouse halves that loss (2 - 2.5), so approval slips half a point: 49.5
$t = $r->tick($broke->with(['buildings' => ['almshouse' => 1]]), new TickContext())->state;
check('almshouse softens it', $t->meters['approval'], 49.5);
check('debt rules', $r->debtRules(), ['due_share' => 0.25, 'interest' => 0.05]);

// Hiring and laying off (the engine's jobs; the hire and fire pages and API need no month). The starting workers add up to the
// people, each draws 15 silver, and a new hire starts at 5.0 (7.0 with an academy) and gains 2 points a day, to 10.0.
$jobs = $r->jobs();
check('workers at the start add up', array_sum(array_column($jobs, 'start')), 100);
check('trades pay 15 silver', array_values(array_unique(array_map(static fn (array $j): string => json_encode($j['wage']), $jobs))), ['{"silver":15}']);
check('skill of a trade', $jobs['farmer']['skill'], ['start' => 5.0, 'max' => 10.0, 'first_start' => 7.0, 'rise' => 2.0]);
check('mages make nothing and have no skill', [$jobs['mage']['produces'], isset($jobs['mage']['skill'])], [[], false]);
check('no hiring months', array_keys($r->actions()), []);
check('a new hire', [$r->onHire($s, 'farmer', 10), $r->onHire($s->with(['buildings' => ['academy' => 1]]), 'farmer', 10)], [5.0, 7.0]);
// 10 hired farmers at 5.0 among 15 at 7.0 average 6.2; 25 of them make 25 x 0.62 = 15.5 -> 16 grain
$hired = $s->with(['population' => 110, 'workers' => ['farmer' => 25] + $s->workers, 'skills' => ['farmer' => 6.2] + $s->skills]);
check('hired farmers', produced($r->tick($hired, new TickContext()))['food'], 16);
// Laid off: with no farmers 85 workers draw 1,275 in wages and nothing is grown. Costs 1,275 + 200 + 40 = 1,515 less 0.07%
// (7 lore on 100 acres) = 1,514; auto-pay settles it: 15,000 + 2,310 - 1,514 = 15,796
$laid = $autopay->with(['workers' => array_diff_key($s->workers, ['farmer' => 1]), 'skills' => array_diff_key($s->skills, ['farmer' => 1])]);
$report = $r->tick($laid, new TickContext());
check('laid off farmers grow nothing', [array_key_exists('food', produced($report)), $report->state->resources['silver']], [false, 15796]);
// People with no work make nothing and cost no wages: land 200 + levies 40 come out of 15,000
$idle = $autopay->with(['workers' => [], 'skills' => []]);
$report = $r->tick($idle, new TickContext());
check('idle people make no silver', [produced($report), $report->state->resources['silver']], [[], 15000 - 240]);
// Workers are cut with the people: 50 people keep 7 + 5 + 10 + 15 + 2 + 5 + 5 = 49 of the 100 workers
check('workers never outnumber the people', array_sum(Limits::fitWorkers($r, $s->with(['population' => 50]))->workers), 49);

// Peoples: trade factors (halfling farmers 120%), wages (ghouls none), dwarves build free, wolfkin build nothing,
// the fey start with their glade and wellspring
$h = $r->newEmpire(['race' => 'halfling']);
check('halfling farmers', round($r->jobFactor($h, 'farmer'), 9), 0.84);
// Ghouls draw no wages: costs 1,740 - 1,500 = 240; 5 lore (10 scholars x 0.7 x 0.75 = 5.25) cuts 0.05%: 239.88 -> 240; auto-pay
// 15,000 + 2,310 - 240 = 17,070
$g = $r->tick($r->newEmpire(['race' => 'ghoul'])->with(['autoPayDebt' => true]), new TickContext())->state;
check('ghouls draw no wages', $g->resources['silver'], 17070);
check('dwarves build free', $r->modifier($r->newEmpire(['race' => 'dwarf']), 'build_cost'), 0.0);
check('wolfkin build nothing', $r->cannotBuild($r->newEmpire(['race' => 'wolfkin']), 'library'), 'race');
check('fey start buildings', $r->newEmpire(['race' => 'fey'])->buildings, ['glade' => 1, 'wellspring' => 1]);
check('elf mages and wages', [$r->modifier($r->newEmpire(['race' => 'elf']), 'magic'), $r->modifier($r->newEmpire(['race' => 'elf']), 'wage')], [1.1, 1.1]);
check('people-only building', $r->cannotBuild($s->with(['buildings' => ['towers' => 1]]), 'maze'), 'race');

// Improvements, one at a time (the engine's construction): a month for each 300 stone, an acre for each 200, both at
// least 1; they stand on housing land. Pulling one down gives nothing back.
check('one improvement at a time', $r->construction(), ['slots' => 1, 'refund' => 0.0]);
$b = $r->buildings();
check('time and acres', array_map(static fn (string $k): array => [$b[$k]['build_turns'], $b[$k]['acres'], $b[$k]['land']],
    ['tavern', 'library', 'academy', 'seer', 'citadel']), [[1, 1, 'acre'], [1, 1, 'acre'], [2, 3, 'acre'], [3, 4, 'acre'], [4, 6, 'acre']]);
// the fey's glade (3 acres) and wellspring (4) take 7 of the 100 acres: room for 93 x 2 = 186; a seer's house takes 4 acres
check('housing land under improvements', [$r->capacity($r->newEmpire(['race' => 'fey'])), Limits::free($r, $s->with(['buildings' => ['seer' => 1]]))['total']],
    [186, 96]);
// an academy under way counts too: 3 acres, room for 97 x 2 = 194
$building = $s->with(['queue' => [['id' => 1, 'building' => 'academy', 'count' => 1, 'left' => 2.0, 'cost' => ['stone' => 600]]]]);
check('a building under way takes its acres', [Limits::used($r, $building)['total'], $r->capacity($building)], [3, 194]);
// A school lifts every trade 3%; a county farmstead makes 50 bushels
check('school', round($r->jobFactor($s->with(['buildings' => ['school' => 1]]), 'builder'), 9), 0.721);
$t = $r->tick($s->with(['buildings' => ['farmstead' => 1]]), new TickContext())->state;
check('farmstead', $t->resources['food'], 1985);   // 2,000 + 61 - 15 = 2,046, less 3% (61.38 -> 61)
// Storage: a granary keeps the grain from spoiling
$t = $r->tick($s->with(['buildings' => ['granary' => 1]]), new TickContext())->state;
check('granary keeps grain', $t->resources['food'], 1996);
// Training: a yard trains 1% of the levies to the first troop
$t = $r->tick($s->with(['buildings' => ['yard' => 1]]), new TickContext())->state;
check('yard trains', [$t->units['levy'], $t->units['sentinel'] ?? 0], [99, 1]);
// The counting house pays 2% on up to 100,000 silver; with auto-pay the month's costs (and the bank's own 40) come out whole
$t = $r->tick($autopay->with(['buildings' => ['bank' => 1]]), new TickContext())->state;
check('counting house', $t->resources['silver'], 15571 + 346 - 40);   // 2% of 17,310 after the month's output, less its 40 upkeep
// The silver mine finds 300 a month on top of the trades' 2,310
check('silver mine', produced($r->tick($s->with(['buildings' => ['mine' => 1]]), new TickContext()))['silver'], 2610);

// Research: 25 lore per acre is the cap, a quarter off every upkeep
check('research cap', $r->modifier($s->with(['resources' => ['lore' => 5000] + $s->resources]), 'upkeep.silver'), 0.75);

// The day's attacks, spells and books: a people's extra or fewer are its race's bonuses, an improvement adds its own
// ([attacks, spells, books, turns] over the base of 7, 15 and 3)
$day = static fn (EmpireState $e): array => [7 + (int)round($r->bonus($e, '+attacks')), 15 + (int)round($r->bonus($e, '+ops')),
    3 + (int)round($r->bonus($e, '+books')), (int)round($r->bonus($e, '+turns'))];
check('human day', $day($s), [7, 15, 3, 0]);
check('reaver day', $day($r->newEmpire(['race' => 'reaver'])), [8, 13, 2, 0]);
check('elf day', $day($r->newEmpire(['race' => 'elf'])), [6, 17, 4, 0]);
check('fey day', $day($r->newEmpire(['race' => 'fey'])), [6, 19, 5, 0]);
check('mannikin and minotaur day', [$day($r->newEmpire(['race' => 'mannikin']))[0], $day($r->newEmpire(['race' => 'minotaur']))[1]], [5, 12]);
check('centaur, goblin and ghoul turns', array_map(static fn (string $p): int => $day($r->newEmpire(['race' => $p]))[3],
    ['centaur', 'goblin', 'ghoul']), [1, 1, -1]);
check('improvements add to the day', [$day($s->with(['buildings' => ['drillhall' => 1]]))[0], $day($s->with(['buildings' => ['seer' => 1]]))[1],
    $day($s->with(['buildings' => ['seer' => 1, 'spire' => 1]]))[1], $day($s->with(['buildings' => ['wandhouse' => 1]]))[2]], [8, 17, 20, 4]);
check('shades have no limit on spells', $day($r->newEmpire(['race' => 'shade'])->with(['buildings' => ['spirithall' => 1]]))[1], 15 + 2 + 1000);
check('the limits', [$r->opLimits(), $r->opGroups()['max']], [['per_day' => 15, 'exempt' => ['scry']], 3]);
// Five books of four spells each (far sight is in none); some peoples may never learn one
$books = [];
foreach ($r->ops() as $op => $def) {
    $books[$def['group'] ?? ''][] = $op;
}
check('the books', array_map('count', $books), ['' => 1, 'sorcery' => 4, 'nature' => 4, 'life' => 4, 'death' => 4, 'chaos' => 4]);
check('far sight is in no book', $books[''], ['scry']);
$groups = $r->opGroups()['groups'];
check('books some peoples may not learn', [in_array('shade', $groups['life']['races'], true), in_array('risen', $groups['life']['races'], true),
    in_array('human', $groups['life']['races'], true), in_array('merfolk', $groups['death']['races'], true),
    in_array('ghoul', $groups['nature']['races'], true), $groups['sorcery']['races'], $groups['chaos']['races']],
    [false, false, true, false, false, [], []]);
$ops = $r->ops();
check('spells that carry off people, lift curses and raise approval', [$ops['charm']['resource'], $ops['lift']['effect'],
    $ops['cheer']['meters'], $ops['discord']['meters'], $ops['cheer']['target']], ['population', 'dispel', ['approval' => 10], ['approval' => -10], 'self']);
check('a failed spell does not name its caster', array_values(array_unique(array_column($ops, 'exposure'))), [0.0]);
check('stupor costs attacks', $ops['stupor']['modifiers'], ['attack' => 0.8, '+attacks' => -2]);

// Approval: hunger costs 10 points; a long revolt cuts work; the ladder follows the rating
$hungry = $s->with(['resources' => ['food' => 0] + $s->resources]);
$t = $r->tick($hungry, new TickContext())->state;
check('hunger approval', [$t->meters['approval'], $t->unrest], [42.0, 'restless']);
check('ladder', [$r->step(60), $r->step(45), $r->step(30), $r->step(29.9)], ['content', 'uneasy', 'restless', 'revolt']);
$at = static fn (float $a, array $more = []): EmpireState => $s->with(['meters' => ['approval' => $a] + $s->meters] + $more);
check('low approval works less', round($r->jobFactor($at(20.0), 'farmer'), 9), 0.525);
check('approval room', $r->capacity($at(100.0)), 300);
// Approval drifts toward 70 by 2 a month, a carnival adds a quarter a month, the Falcon's gaze a point
check('drift down', $r->tick($at(90.0), new TickContext())->state->meters['approval'], 88.0);
check('a carnival', $r->tick($at(70.0, ['buildings' => ['carnival' => 1]]), new TickContext())->state->meters['approval'], 70.25);
check('the Falcon\'s gaze', $r->tick($at(70.0, ['effects' => ['+approval' => 1.0]]), new TickContext())->state->meters['approval'], 71.0);
check('approval runs the ladder', [$r->tick($at(59.0), new TickContext())->state->unrest, $r->tick($at(57.0), new TickContext())->state->unrest],
    ['content', 'uneasy']);
check('approval stays within 0 to 100', [$r->meters()['approval']['min'], $r->meters()['approval']['max']], [0.0, 100.0]);

// The Falcon's gaze (+work, +scholars, +sight): workers do 10% more, scholars 40%, far sight never fails
$gaze = $s->with(['effects' => ['+work' => 0.1, '+scholars' => 0.3, '+sight' => 1.0]]);
check('the gaze lifts work', [round($r->jobFactor($gaze, 'farmer'), 9), round($r->jobFactor($gaze, 'scientist'), 9)], [0.77, 0.98]);
check('far sight without the gaze', round($r->opChance('scry', 0.3, $s, $s)['chance'], 9), 0.5);
check('far sight with the gaze', $r->opChance('scry', 0.3, $gaze, $s)['chance'], 1.0);
check('other spells are not made sure', round($r->opChance('pilfer', 0.8, $gaze, $s)['chance'], 9), 0.5);
$title = Rulesets::load('glassfalcon', $dir)['daily_titles']['falcon'];
check('the title', [$title['category'], $title['min'], $title['modifiers']], ['score', 2000, ['+work' => 0.1, '+scholars' => 0.3, '+approval' => 1, '+sight' => 1]]);

// The army's quality: half strength at 0 to full at 100, over the approval ladder's morale (content 1.0)
$army = static fn (float $q, array $more = []): EmpireState => $s->with(['unrest' => 'content', 'meters' => ['quality' => $q] + $s->meters] + $more);
check('army quality', array_map(static fn (float $q): float => round($r->battleMorale($army($q)), 9), [100.0, 60.0, 50.0, 0.0]), [1.0, 0.8, 0.75, 0.5]);
check('quality and approval together', round($r->battleMorale($s->with(['meters' => ['quality' => 50.0] + $s->meters])), 9), 0.7125);   // 0.95 x 0.75
// It mends 5 points a month at home, up to 100
check('quality mends', [$r->tick($army(60.0), new TickContext())->state->meters['quality'], $r->tick($army(98.0), new TickContext())->state->meters['quality']],
    [65.0, 100.0]);
// An attack wears it: 6 points, and a win over a defence more than twice as weak 2 more for each step above double (up to 6 more)
$wear = static fn (array $battle, EmpireState $a): float => $r->battleOutcome('seize', $battle, 0.1, $a, $s)['attacker']->meters['quality'];
check('attacks wear the army', [$wear(['won' => false, 'attack' => 100.0, 'defence' => 200.0], $army(100.0)),
    $wear(['won' => true, 'attack' => 150.0, 'defence' => 100.0], $army(100.0)),
    $wear(['won' => true, 'attack' => 300.0, 'defence' => 100.0], $army(100.0)),
    $wear(['won' => true, 'attack' => 1000.0, 'defence' => 100.0], $army(100.0))], [94.0, 94.0, 92.0, 88.0]);
check('a lost attack wears no more than the base', $wear(['won' => false, 'attack' => 900.0, 'defence' => 100.0], $army(100.0)), 94.0);
check('an infirmary halves the wear', [$wear(['won' => false, 'attack' => 1.0, 'defence' => 1.0], $army(100.0, ['buildings' => ['infirmary' => 1]])),
    $wear(['won' => true, 'attack' => 300.0, 'defence' => 100.0], $army(100.0, ['buildings' => ['infirmary' => 1]]))], [97.0, 96.0]);
check('quality never goes below 0', $wear(['won' => false, 'attack' => 1.0, 'defence' => 1.0], $army(3.0)), 0.0);
// Walls shield a tenth of a plunder: 20% of 15,000 silver less a tenth is 18% = 2,700
check('walls still shield what is taken', $r->battleOutcome('plunder', ['won' => true], 0.2, $s, $s->with(['buildings' => ['walls' => 1]]))['gains']['silver'], 2700);

// Goods on the road (a deal or aid): food, weapons and runes lose 5% unless the sender keeps wagons; troops that come bring their
// quality down to the 60 they carry, blended with the army that was there, and never lift a worn one
$goods = ['food' => 1000, 'silver' => 500, 'runes' => 10, 'weapons' => 101, 'stone' => 7];
check('goods spoil on the road', $r->onTransfer($goods, $s, $s, 'deal')['goods'], ['food' => 950, 'silver' => 500, 'runes' => 9, 'weapons' => 95, 'stone' => 7]);
check('wagons keep them whole', $r->onTransfer($goods, $s->with(['buildings' => ['wagons' => 1]]), $s, 'aid')['goods'], $goods);
check('a pinch of runes spoils away', $r->onTransfer(['runes' => 1], $s, $s, 'deal')['goods'], []);
$come = $r->onTransfer(['sentinel' => 100], $s, $s, 'deal');
check('troops arrive', [$come['goods'], $come['to']->meters['quality']], [['sentinel' => 100], 80.0]);   // (100 x 100 + 60 x 100) / 200
$worn = $s->with(['meters' => ['quality' => 50.0] + $s->meters]);
check('troops never mend an army', $r->onTransfer(['sentinel' => 100], $s, $worn, 'deal')['to']->meters['quality'], 50.0);   // (50 x 100 + 60 x 100) / 200 = 55, but never above 50
check('troops may be traded', [$r->units()['sentinel']['trade'], $r->units()['levy']['trade'], $r->units()['sellsword']['trade']], [true, true, true]);

// The pacts: open markets cut wages for the county with more land only; kinship grows with the partner's size (a ratio held between
// half and double) and with the days it has stood (up to 8)
$land = static fn (int $acres): array => ['land' => $acres, 'score' => 0, 'networth' => 0];
check('open markets: the larger county', $r->treatyModifiers('freetrade', 'proposer', $land(200), $land(100), 0), ['wage' => 0.95]);
check('open markets: the smaller or equal county', [$r->treatyModifiers('freetrade', 'acceptor', $land(100), $land(200), 5),
    $r->treatyModifiers('freetrade', 'acceptor', $land(100), $land(100), 5)], [[], []]);
check('kinship of equals', round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(100), 0)['growth'], 9), 1.03);
check('kinship with a giant or a mouse', [round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(900), 0)['growth'], 9),
    round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(20), 0)['growth'], 9)], [1.06, 1.015]);
check('kinship deepens with days', [round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(100), 23)['growth'], 9),
    round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(100), 72)['growth'], 9),
    round($r->treatyModifiers('kinship', 'proposer', $land(100), $land(100), 24 * 30)['growth'], 9)], [1.03, 1.045, 1.07]);
check('other pacts add nothing', $r->treatyModifiers('alliance', 'proposer', $land(100), $land(100), 100), []);
$tr = $r->treaties();
check('the protector\'s oath', [$tr['protector']['proposer']['defend'], $tr['protector']['acceptor']['tribute'], $tr['protector']['acceptor']['defend'],
    $tr['protector']['limit']], [0.2, ['silver' => 0.1], 0, 1]);
check('a pledge of no war stops the allies helping', [$tr['truce']['blocks_defend'], isset($tr['peace']['blocks_defend'])], [true, false]);
check('no shared modifiers on the uneven pacts', [isset($tr['freetrade']['modifiers']), isset($tr['kinship']['modifiers'])], [false, false]);

// The sellswords: a hall's county is offered a company of 100 on 35% of the days, anyone who pays can hire them, and they are no one's people
$offer = static fn (EmpireState $e): array => ['state' => $e, 'score' => 0, 'networth' => 0, 'name' => 'x'];
$hall = $s->with(['buildings' => ['sellswords' => 1]]);
$dice = new Dice([0.2, 0.5]);
check('the hall is offered a company', $r->offersFor(new World(), [1 => $offer($hall), 2 => $offer($s), 3 => $offer($hall)], $dice),
    [['empire' => 1, 'kind' => 'sellswords', 'params' => ['amount' => 100]]]);
check('only counties with a hall roll', $dice->left(), 0);
$o = $r->feature('offers')['sellswords'];
check('the offer', [$o['price'], $o['action'], $o['params'], $o['hours']], [['silver' => 1500], 'hire_sellswords', ['amount' => 100], 24]);
$ctx = new ActionContext(1_000_000, new class implements Random { public function between(float $min, float $max): float { return $min; } });
$hire = $r->perform('hire_sellswords', $s, null, ['amount' => 100], $ctx);
check('sellswords join', [$hire->self->units['sellsword'], $hire->self->units['levy'], $hire->result], [100, 100, ['sellswords' => 100]]);
check('sellswords join those already hired', $r->perform('hire_sellswords', $hire->self, null, ['amount' => 50], $ctx)->self->units['sellsword'], 150);
check('hiring them costs silver, no months', [$r->rulesetActions()['hire_sellswords']['cost'], $r->rulesetActions()['hire_sellswords']['turns']],
    [['silver' => 30], [0, 0]]);
$u = $r->units()['sellsword'];
check('sellswords', [$u['attack'], $u['defence'], $u['buyable'] ?? null, $u['races'] ?? [], $r->mayTrain($s, 'sellsword')], [7, 4, false, [], true]);

// A year of plain months stays fed and paid (auto-pay on)
$t = $autopay; for ($i = 0; $i < 8; $i++) { $t = $r->tick($t, new TickContext())->state; }
echo "after a year: ", json_encode(['silver' => $t->resources['silver'], 'grain' => $t->resources['food'],
    'people' => $t->population, 'approval' => $t->meters['approval'], 'score' => $r->score($t)]), "\n";
check('a year content', $t->unrest, 'content');

// The land market and the common market (balance, from simulated rounds): an acre costs 545 silver and 14 more for each acre the buyer
// holds, so a county's price rises with its size; at the start a county holds 100 acres, and at 4,000 an acre costs 56,545. The market
// opens with 20,000 acres and gains 2,000 a day, far more than a round's counties buy at those prices. A county has room for 2 people
// an acre at 50% approval. The grain the computer rulers live on is bought on the common market, so it holds enough for them.
$lm = $r->landMarket();
check('land market', [$lm['price'], $lm['price_per_acre'], $lm['stock'], $lm['refill_per_day']], [545, 14, 20000, 2000]);
check('the price of an acre by size', array_map(static fn (int $acres): int => (int)ceil($lm['price'] + $lm['price_per_acre'] * $acres), [100, 1000, 4000]),
    [1945, 14545, 56545]);
check('room for two people an acre', $r->landTypes()['acre']['housing'], 2);
$food = $r->worldMarket()['food'];
check('the grain market', [$food['price'], $food['stock'], $food['refill_per_day']], [3.5, 400000, 100000]);

// Bad sections of the county's own are refused
function refused(array $c): array { try { return ['accepted as ' . (new FalconRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('glassfalcon', $dir);
$c['labour']['trained']['building'] = 'tower';
$c['labour']['discontent']['floor'] = 2;
$c['labour']['bonuses']['tower'] = ['farmer' => 1.1];
$c['peoples']['human']['jobs'] = ['miner' => 1.1];
check('bad labour refused', refused($c), ['labour.trained must name a building and the skill its hires start with',
    'labour.discontent must give `below` (above 0) and a `floor` from 0 to 1', 'labour.bonuses.tower is not a building',
    'peoples.human.jobs.miner is not a job']);
$c = Rulesets::load('glassfalcon', $dir);
$c['approval']['drift'] = -1;
$c['approval']['lasting']['tower'] = 1;
$c['storage']['granary'] = 'mana';
$c['research']['resource'] = 'mana';
check('bad approval, storage, research refused', refused($c), [
    'approval.drift must be a number of 0 or more', 'approval.lasting.tower is not a building',
    'storage.granary must be a building that keeps a resource', 'research.resource is not a resource']);
$c = Rulesets::load('glassfalcon', $dir);
$c['army_quality']['wear'] = -1;
$c['army_quality']['floor'] = 2;
$c['army_quality']['infirmary']['building'] = 'tower';
$c['transit']['spoils']['food'] = 2;
$c['transit']['spoils']['mana'] = 0.1;
check('bad quality and transit refused', refused($c), ['army_quality.wear must be a number of 0 or more',
    'army_quality.floor must be from 0 to 1', 'army_quality.infirmary must name a building and the share of the wear it leaves',
    'transit.spoils.food must be a resource and a share from 0 to 1', 'transit.spoils.mana must be a resource and a share from 0 to 1']);
$c = Rulesets::load('glassfalcon', $dir);
$c['transit']['carried_by'] = 'cart';
$c['pacts']['freetrade']['larger_wage'] = 'less';
$c['pacts']['kinship']['per_day'] = -1;
$c['mercenaries'] = ['building' => 'sellswords', 'unit' => 'ghost', 'chance' => 2, 'company' => 0];
check('bad transit, pacts and mercenaries refused', refused($c), [
    'transit must name the building that carries goods safely and the quality traded troops bring',
    'pacts.freetrade.larger_wage must be a number', 'pacts.kinship.per_day must be a number of 0 or more',
    'mercenaries must name the hall, the unit, a chance from 0 to 1 and the size of a company']);
// the engine's own sections stay in the engine's shape
$c = Rulesets::load('glassfalcon', $dir);
$c['upkeep']['due_share'] = 2;
$c['construction']['slots'] = 0;
$c['op_groups']['max'] = 0;
check('bad engine sections refused', count(refused($c)) >= 1 && !str_starts_with(refused($c)[0], 'accepted'), true);

// Everything the game names has wording of its own, and the new lines are voiced
$lang = require "$dir/glassfalcon/lang/en.php";
$named = static fn (string $kind, string $key): bool => isset($lang["$kind.$key"]) || isset($lang["name.$key"]);
$missing = [];
$kinds = ['resource' => array_keys($r->resources()), 'land_type' => array_keys($r->landTypes()), 'unit' => array_keys($r->units()),
    'building' => array_keys($r->buildings()), 'job' => array_keys($r->jobs()), 'race' => array_keys($r->races()),
    'attack_type' => array_keys($r->attackTypes()), 'op' => array_keys($r->ops()), 'op_group' => array_keys($r->opGroups()['groups']),
    'action' => array_keys($r->rulesetActions()), 'meter' => array_keys($r->meters()), 'treaty' => array_keys($r->treaties()),
    'offer' => array_keys($r->feature('offers')), 'title' => array_keys($r->feature('daily_titles'))];
foreach ($kinds as $kind => $keys) {
    foreach ($keys as $key) {
        if (!$named($kind, $key)) {
            $missing[] = "$kind.$key";
        }
    }
}
foreach (['offer.sellswords.desc', 'modifier.work', 'modifier.scholars', 'modifier.approval', 'modifier.sight', 'news.sellswords_hired',
    'done.hire', 'done.fire', 'done.demolish', 'event.debt', 'event.debt_paid', 'event.unpaid', 'error.no_idle', 'error.slots_full'] as $key) {
    if (!isset($lang[$key])) {
        $missing[] = $key;
    }
}
check('every name and new line is worded', $missing, []);
check('no old hiring lines left', array_values(array_filter(array_keys($lang), static fn (string $k): bool => str_starts_with($k, 'action.hire') && $k !== 'action.hire_sellswords')), []);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/glassfalcon/lang/en.php"), []);

// engines before 0.7 also ask whether the files match a tested version ($verify, $tested); from 0.7 only the folder counts
$offeredArgs = (new ReflectionMethod(Rulesets::class, 'offered'))->getNumberOfParameters() > 1 ? [false, [], $dir] : [$dir];
[$ok, $why] = Rulesets::offered(...$offeredArgs);
check('offered to a server', in_array('glassfalcon', array_keys($ok), true), true);
// Bonuses in force: dwarves build free (listed under their race) and lore cuts upkeep; every modifier's parts
// multiply to its total.
$d = $r->newEmpire(['race' => 'dwarf']);
$bonus = sourcesAddUp($r, $d->with(['resources' => ['lore' => 500] + $d->resources]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['research']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Abdicating and starting over, and idle counties cleared after 7 days
if (method_exists($r, 'defeat')) {
    $d = $r->defeat();
    check('defeat settings', [$d['abdicate'], $d['restart']['allowed'], $d['idle_days'], $d['idle_action'], $d['when']],
        ['dead', true, 7, 'delete', []]);
}

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, ['race' => 'human']);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'glassfalcon', "$dir/glassfalcon/lang/en.php", [
    'term.empire' => 'county', 'term.empires' => 'counties', 'term.alliance' => 'league', 'term.treaty' => 'pact',
    'page.my_empire' => 'My county', 'page.found' => 'Raise your county', 'page.war' => 'Muster',
    'page.diplomacy' => 'Pacts', 'page.market' => 'Marketplace', 'page.bank' => 'Treasury',
    'page.messages' => 'Letters', 'page.rankings' => 'Roll of counties', 'page.news' => 'Heralds',
    'page.hall_of_fame' => 'Hall of the Falcon'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/glassfalcon/lang/en.php", 'heraldry:humanist glass:humanist / heraldry'), []);
// Every people, building, troop, spell, attack and store has its picture, and the files keep to the engine's limits
pictureChecks($r, 'glassfalcon', $dir, ['races' => 'races', 'buildings' => 'buildings']);

// Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and
// where the engine has the strategy, a ruler puts its idle people to work in the game's trades (the engine does the hiring).
$cfg = Rulesets::load('glassfalcon', $dir);
computerNameChecks($cfg);
if (computerEngine($r)) {
    $view = ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 8,
        'resources' => ['silver' => 75000, 'food' => 12000, 'stone' => 1000, 'weapons' => 2000, 'runes' => 125, 'lore' => 0],
        'meters' => ['approval' => 50.0, 'quality' => 100.0], 'units' => ['levy' => 100], 'workers' => $s->workers, 'idle' => 40,
        'population' => 140, 'score' => 100, 'protected_turns' => 0], 'modifiers' => ['totals' => []]];
    $runs = computerSweep(new \RealmForge\Engine\Computer\EmpireStrategy($r), $view, computerRivals([100, 100, 100]),
        ['seeds' => 30, 'wire' => ['turns' => ['action', 'times'], 'hire' => ['job', 'count'], 'fire' => ['job', 'count']]]);
    $hires = computerMoves($runs, 'hire');
    check('computer rulers hire idle people into the game\'s trades, and never more than are idle', [count($hires) > 0,
        array_values(array_diff(array_column(array_column($hires, 1), 'job'), array_keys($r->jobs()))),
        max(array_column(array_column($hires, 1), 'count')) <= 40], [true, [], true]);
    // Their hints (balance): they never lay a worker off (the strategy would lay off every trade but the alchemists' and the
    // merchants', and with it the grain and the runes) and never pull an improvement down; they care more for land and spells
    check('computer rulers never lay a worker off', computerCount($runs, 'fire'), 0);
    $view['empire']['buildings'] = ['tavern' => 1, 'mill' => 1, 'library' => 1];
    $pulled = computerSweep(new \RealmForge\Engine\Computer\EmpireStrategy($r), $view, computerRivals([100, 100, 100]),
        ['seeds' => 30, 'wire' => ['turns' => ['action', 'times'], 'demolish' => ['building', 'count']]]);
    check('computer rulers never pull an improvement down', computerCount($pulled, 'demolish'), 0);
    check('computer hints', [$cfg['computer']['actions'], array_map(static fn (array $p): array => $p['priorities'], $cfg['computer']['personalities'])],
        [['fire' => ['never' => true], 'demolish' => ['never' => true]],
            ['builder' => ['land' => 5, 'ops' => 3], 'raider' => ['land' => 5, 'ops' => 4, 'diplomacy' => 3],
                'trader' => ['land' => 5, 'ops' => 3], 'turtle' => ['land' => 5, 'ops' => 3]]]);
    check('computer build order reaches the counting house', array_slice($cfg['computer']['build_order'], -4), ['townhall', 'marketplace', 'guild', 'bank']);
}

// The war before an attack, which this game requires: the engine's own strategy declares it (the game has no strategy class of
// its own), in states built the way GET /api/v1/me shows them.
if (computerEngine($r)) {
    check('computer strategy: the config names no class, so the engine\'s own strategy plays', isset($cfg['computer']['strategy']), false);
    $view = ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 8,
        'resources' => ['silver' => 500000, 'food' => 100000, 'stone' => 1000, 'weapons' => 20000, 'runes' => 5000, 'lore' => 0],
        'meters' => ['approval' => 50.0, 'quality' => 100.0], 'units' => ['levy' => 500, 'sentinel' => 200], 'workers' => ['mage' => 5], 'population' => 10000, 'score' => 5000, 'protected_turns' => 0],
        'modifiers' => ['totals' => []]];
    computerWarChecks(new \RealmForge\Engine\Computer\EmpireStrategy($r), $view,
        ['turns' => ['action', 'times'], 'attack' => [], 'declare_war' => [], 'train' => [], 'build' => []], 'a ruler');
}


// Group attacks (RealmForge 0.6, docs/RULESETS.md#group-attacks): up to four counties of a league pool their armies in a seizing, an
// abduction or a plunder.
if (groupEngine()) {
    groupSettingChecks('glassfalcon', $r, $dir, ['enabled' => true, 'types' => null, 'window_minutes' => 240, 'min_members' => 2, 'max_members' => 4,
        'partners' => false, 'nations' => false, 'nation_target' => 'strongest', 'share' => 0.8, 'turns' => null, 'launch_early' => true,
        'cancel' => true], ['seize', 'abduct', 'plunder'], null, refused(...));
    // A pool by hand: A commits 100 levies (2 each) and 50 sentinels (6), B 50 levies and 30 bannerets (8): strength 500 and 340 of 840.
    // The pool loses 10 levies, 2 sentinels and a banneret; a county's seizing takes a tenth of 1,000 acres and a plunder 15% of its stores.
    $group = groupService($r);
    $pool = ['a' => ['levy' => 100, 'sentinel' => 50], 'b' => ['levy' => 50, 'banneret' => 30]];
    check('group strength by committed attack', [$group->strength($pool['a']), $group->strength($pool['b'])], [500.0, 340.0]);
    check('the pool\'s losses follow what each committed', \RealmForge\Engine\GroupAttackService::spread(['levy' => 10, 'sentinel' => 2, 'banneret' => 1], $pool),
        ['a' => ['levy' => 7, 'sentinel' => 2], 'b' => ['levy' => 3, 'banneret' => 1]]);
    $seized = $r->battleOutcome('seize', ['won' => true], 0.1, $s->with(['land' => ['acre' => 1000]]), $s->with(['land' => ['acre' => 1000]]));
    check('the seized acres split by strength, at four fifths', [$seized['gains'], groupSplit($seized['gains'], ['a' => 500.0, 'b' => 340.0], 0.8)],
        [['acre' => 100], ['a' => ['acre' => 47], 'b' => ['acre' => 32]]]);
    $plundered = $r->battleOutcome('plunder', ['won' => true], 0.15, $s, $s);
    check('the plunder splits by strength, each good rounded down', [$plundered['gains'], groupSplit($plundered['gains'], ['a' => 500.0, 'b' => 340.0], 0.8)],
        [['silver' => 2250, 'food' => 300, 'stone' => 30, 'weapons' => 60, 'runes' => 3], ['a' => ['silver' => 1071, 'food' => 142, 'stone' => 14,
            'weapons' => 28, 'runes' => 1], 'b' => ['silver' => 728, 'food' => 97, 'stone' => 9, 'weapons' => 19, 'runes' => 0]]]);
    groupComputerChecks('glassfalcon', $r, new \RealmForge\Engine\Computer\EmpireStrategy($r), ['levy' => 500, 'sentinel' => 200], 'seize', 8, 0);
}

finish();
