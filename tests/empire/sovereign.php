<?php

declare(strict_types=1);

/**
 * Checks for the Sovereign Stars ruleset (rulesets/empire/sovereign) against a RealmForge checkout: the package loads, the
 * first two years worked out by hand, inflation, research, pollution, housing on the capitol worlds, the fleets' need
 * for commanders and tenders, the flagship, raids and invasions, the ladder and civil war, the passing freighters, the
 * lottery's limits and wording, and that bad sections of the empire's own are refused.
 *
 *   php tests/empire/sovereign.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/sovereign.php';
require dirname(__DIR__) . '/lib/check.php';
use RealmForge\Core\Rulesets;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Sovereign\SovereignRuleset;

$r = EmpireFamily::ruleset('sovereign', $dir);
$s = $r->newEmpire([]);
check('start', [$s->totalLand(), $s->population, $s->resources['credits'], $s->resources['food'], $s->unrest],
    [27, 40, 10000, 0, 'peaceful']);
check('start worlds', array_filter($s->land), ['ore' => 9, 'tourism' => 9, 'food' => 1, 'urban' => 3, 'education' => 3,
    'research' => 1, 'government' => 1]);
check('start room', $r->capacity($s), 324);

// The first year, by hand (one laboratory world lifts planet output by 0.5%):
//  ore 9 x 2,555 = 22,995 x 1.005 = 23,110; resorts 9 x 2,920 + city trade 3 x 210 = 26,910 x 1.005 = 27,045;
//  tax 40 x 300 x 23% = 2,760; planets 27 x 980 = 26,460; the frigate the laboratory built costs 10
//  credits 10,000 + 23,110 + 27,045 + 2,760 - 26,460 - 10 = 36,445
//  food 53 x 1.005 = 53, less 40 x 0.375 = 15 eaten: 38
//  people: 3 x 4.2 + 1% of 40 = 13 born; 3 x 17 x (1 - 40/324 x 0.1) = 50.4 -> 50 arrive; none die or leave: 103
$t = $r->tick($s, new TickContext())->state;
check('year 1 credits', $t->resources['credits'], 36445);
check('year 1 food', $t->resources['food'], 38);
check('year 1 people', $t->population, 103);
check('year 1 frigate and flagship', [$t->units['light'], $t->resources['command']], [1, 5]);
// The second year: 12.6 + 1.03 = 14 born; 51 x (1 - 103/324 x 0.1) = 49 arrive; 1 dies; 103 x 103/324 x 0.1 = 3 leave
$report = $r->tick($t, new TickContext());
check('year 2 people moves', $report->params('people'), ['born' => 14, 'came' => 49, 'died' => 1, 'left' => 3, 'change' => 59]);
check('year 2 people', $report->state->population, 162);

// Inflation: craft cost 0.4% more and upkeep 0.2% more for each planet past 27; a small empire pays less, to a floor
$big = $s->with(['land' => ['ore' => 19] + $s->land]);
check('inflation at 37', [$r->modifier($big, 'unit_cost'), $r->modifier($big, 'upkeep.credits')], [1.04, 1.02]);
check('inflation floor', $r->modifier($s->with(['land' => ['ore' => 1]]), 'unit_cost'), 0.9);
// Research: 0.5% a laboratory world, up to 25%; it lifts credits and food, not craft
check('research 10', $r->modifier($s->with(['land' => ['research' => 10] + $s->land]), 'production.credits'), 1.05);
check('research cap', $r->modifier($s->with(['land' => ['research' => 80] + $s->land]), 'production.food'), 1.25);
check('research leaves craft', $r->modifier($s->with(['land' => ['research' => 10] + $s->land]), 'production.light'), 1.0);
// Pollution: 10 fuel worlds pollute 10 of 37; 3 scrubber worlds clear 12
check('pollution', $r->pollution($s->with(['land' => ['petroleum' => 10] + $s->land])), 10 / 37);
check('scrubbed', $r->pollution($s->with(['land' => ['petroleum' => 10, 'antipollution' => 3] + $s->land])), 0.0);
$dirty = $r->tick($s->with(['land' => ['petroleum' => 20] + $s->land]), new TickContext())->state;
$clean = $r->tick($s->with(['land' => ['petroleum' => 20, 'antipollution' => 5] + $s->land]), new TickContext())->state;
check('pollution costs resort income', $clean->resources['credits'] - $dirty->resources['credits'] > 10000, true);

// Housing: a capitol world holds 50 commanders or 300 operatives; frigates can't be bought
check('frigates not for sale', $r->mayTrain($s, 'light'), false);
check('room for commanders', $r->mayTrain($s, 'general'), true);
check('capitol full', $r->mayTrain($s->with(['units' => ['general' => 25, 'agent' => 150]]), 'agent'), false);
check('marines need no room', $r->mayTrain($s->with(['units' => ['general' => 50]]), 'soldier'), true);

// An invasion: 100 marines with 1 commander leave 50 behind; 200 strikecraft with 1 tender leave 100 (200 power);
// a half-built flagship adds half again to 10 battlecruisers (10 x 6 x 0.5 = 30)
$fleet = $s->with(['units' => ['soldier' => 100, 'general' => 1, 'fighter' => 200, 'carrier' => 1, 'heavy' => 10],
    'resources' => ['command' => 50] + $s->resources]);
check('invasion power', $r->attackPower('invasion', 1000.0, $fleet, $s), 1000.0 - 50 - 200 + 30);
check('raids need no commanders', $r->attackPower('ambush', 100.0, $fleet, $s), 100.0);
// A won raid takes nobody: the target loses a twentieth of its marines and a step on the ladder
$target = $s->with(['units' => ['soldier' => 200]]);
$out = $r->battleOutcome('ambush', ['won' => true], 0.01, $fleet, $target);
check('raid', [$out['defender']->units['soldier'], $out['defender']->unrest, $out['defender']->population], [190, 'mild', 40]);
// A won invasion takes a tenth of the planets and of the credits
$out = $r->battleOutcome('invasion', ['won' => true], 0.1, $fleet, $s);
check('invasion takes', [$out['gains']['credits'], $out['defender']->resources['credits'], $out['defender']->land['ore']],
    [1000, 9000, 9]);

// The ladder: hunger is two steps, a tax over 50% one; a quiet year lifts one
$hungry = $s->with(['land' => ['food' => 0] + $s->land]);
check('hunger', $r->tick($hungry, new TickContext())->state->unrest, 'riots');
check('riotous tax', $r->tick($s->with(['taxRate' => 60]), new TickContext())->state->unrest, 'mild');
check('quiet year', $r->tick($s->with(['unrest' => 'riots']), new TickContext())->state->unrest, 'mild');
// Unpaid bills: one step, but none with a capitol world for every 10 planets
$broke = $s->with(['resources' => ['credits' => 0] + $s->resources, 'land' => ['ore' => 0, 'tourism' => 0, 'government' => 0] + $s->land]);
check('unpaid', $r->tick($broke, new TickContext())->state->unrest, 'mild');
check('unpaid, calmed', $r->tick($broke->with(['land' => ['government' => 1] + $broke->land]), new TickContext())->state->unrest,
    'peaceful');
// Civil war: 2% of planets and people a year at armed uprisings, 4% at revolution, 6% under a junta
$war = $s->with(['unrest' => 'revolution', 'land' => ['ore' => 100] + $s->land, 'population' => 300,
    'resources' => ['food' => 0] + $s->resources]);
$t = $r->tick($war, new TickContext())->state;
check('civil war', [$t->unrest, $t->land['ore']], ['coup', 94]);   // revolution + 2 steps = coup, 3 steps past uprisings: 6%

// Bad sections of the empire's own are refused
function refused(array $c): array { try { return ['accepted as ' . (new SovereignRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('sovereign', $dir);
$c['earnings']['moon'] = ['credits' => 5, 'ladder' => [1]];
$c['people']['birth_rate'] = -1;
check('bad earnings and people refused', refused($c), ['people.birth_rate must be a number of 0 or more',
    'earnings.moon is not a land type', 'earnings.moon.ladder must give one number for every unrest level']);
$c = Rulesets::load('sovereign', $dir);
$c['command']['unit'] = 'dreadnought';
$c['housing']['units']['general'] = 0;
$c['escorts']['fighter'] = ['tug', 100];
$c['ladder']['civil_war_from'] = 9;
check('bad command, housing, escorts, ladder refused', refused($c), ['command.unit is not a unit',
    'housing.units.general must be a unit and a whole number above 0',
    'escorts.fighter must be a unit, with an escort unit and how many each escort covers',
    'ladder.civil_war_from must be a step on the ladder']);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/sovereign/lang/en.php"), []);

[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', in_array('sovereign', array_keys($ok), true), true);
// Bonuses in force: size inflation and research are listed, and every modifier's parts multiply to its total.
$bonus = sourcesAddUp($r, $s->with(['land' => ['research' => 20] + $s->land]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['inflation', 'research']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Passing freighters (RealmForge 0.4's offers; an older engine ignores the section): each kind is named and
// described, grain comes cheaper than the market's base price, and the hauler pays more than the market buys back for
$offers = Rulesets::load('sovereign', $dir)['offers'];
$words = require "$dir/sovereign/lang/en.php";
$unnamed = [];
foreach (array_keys($offers) as $kind) {
    foreach (["offer.$kind", "offer.$kind.desc"] as $key) {
        if (!isset($words[$key])) {
            $unnamed[] = $key;
        }
    }
}
check('freighters named', [array_keys($offers), $unnamed], [['grain_freighter', 'food_hauler', 'merchant_convoy'], []]);
$food = Rulesets::load('sovereign', $dir)['market']['food'];
check('freighter prices', [$offers['grain_freighter']['price']['credits'] / $offers['grain_freighter']['gives']['resources']['food'] < $food['price'],
    $offers['food_hauler']['gives']['resources']['credits'] / $offers['food_hauler']['price']['food'] > $food['price'] * $food['sell_share']],
    [true, true]);

// The lottery module's limits (RealmForge 0.4's module API 2; an older engine ignores the section) and its wording: each
// line exists and uses only the parameters the module passes (modules/empire/lottery/Lottery.php)
check('lottery limits', Rulesets::load('sovereign', $dir)['modules'],
    ['lottery' => ['resource' => 'credits', 'max_stake' => 2500, 'daily' => 3, 'allow' => ['credits', 'notice']]]);
$passed = ['won' => ['numbers', 'ticket', 'matches', 'prize', 'resource'], 'lost' => ['numbers', 'ticket', 'matches'],
    'jackpot' => ['empire', 'prize', 'resource', 'numbers']];
$lottery = [];
foreach ($passed as $event => $params) {
    $line = $words["news.module.lottery.$event"] ?? '';
    $used = preg_match_all('/\{([a-z_]+)\}/', $line, $found) ? $found[1] : [];
    $lottery[$event] = [$line !== '', array_values(array_diff($used, $params)), array_values(array_diff($params, $used)) === []];
}
check('lottery wording', $lottery, ['won' => [true, [], true], 'lost' => [true, [], true], 'jackpot' => [true, [], true]]);

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, []);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'sovereign', "$dir/sovereign/lang/en.php", [
    'term.empire' => 'empire', 'term.land' => 'planets', 'term.acre' => 'planet', 'term.acres' => 'planets',
    'term.alliance' => 'coalition', 'term.treaty' => 'accord',
    'term.treaties' => 'accords', 'page.found' => 'Found your empire', 'page.war' => 'Fleet command',
    'page.diplomacy' => 'Accords', 'page.market' => 'Exchange', 'page.offers' => 'Passing freighters',
    'page.messages' => 'Transmissions', 'page.rankings' => 'Galactic standings', 'page.news' => 'Galactic news',
    'page.hall_of_fame' => 'Hall of Sovereigns'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/sovereign/lang/en.php", 'deepspace:system bridge:mono / deepspace'), []);

// Computer rulers (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names.
$cfg = Rulesets::load('sovereign', $dir);
$words = $cfg['computer']['names'] ?? [];
check('computer names: player words are 2 to 12 letters or digits', array_values(array_filter($words['players'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9]{2,12}$/', $w) !== 1)), []);
check('computer names: empire words pass the empire name rule', array_values(array_filter($words['empires'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9][A-Za-z0-9 \'.-]{1,30}[A-Za-z0-9.]$/', $w) !== 1 || str_contains($w, '  '))), []);
check('computer names: there are words of both kinds', [count($words['players'] ?? []) >= 5, count($words['empires'] ?? []) >= 5], [true, true]);

finish();
