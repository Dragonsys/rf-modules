<?php

declare(strict_types=1);

/**
 * Checks for the Ashen Baronies ruleset (rulesets/empire/baronies) against a RealmForge checkout: the package loads, a year
 * worked out by hand, the foundries and ore ridges, the tech level and its cap, coasts on the support ladder, the tax
 * drag on growth, hunger and unpaid upkeep, and that bad sections of the barony's own are refused.
 *
 *   php tests/empire/baronies.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/baronies.php";
require dirname(__DIR__) . "/lib/check.php";
use RealmForge\Core\Rulesets;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Baronies\BaronyRuleset;
$r = EmpireFamily::ruleset('baronies', $dir);
$s = $r->newEmpire([]);
check('start regions', $s->totalLand(), 15);
check('start people', $s->population, 10000);

// One plain year, by hand:
//  produce: coasts 3 x 4330 + ridges 5 x 3750 + flats 5 x 4390 = 53,690 gold; farms 2 x 301 = 602 rations
//  tithes:  10,000 x 3.455 x 15% = 5,182.5 -> 5,183
//  upkeep:  15 regions x 913 + 100 infantry x 0.4 = 13,735; gold 2,000 + 53,690 + 5,183 - 13,735 = 47,138
//  feed:    10,000 x 0.015 + 100 x 0.01 = 151; rations 1,000 + 602 - 151 = 1,451; 5% spoil (72.55 -> 73) = 1,378
//  grow:    4% of 10,000 = 400 (shelter for 15,000)
$t = $r->tick($s, new TickContext())->state;
check('plain year gold', $t->resources['gold'], 47138);
check('plain year rations', $t->resources['food'], 1378);
check('plain year people', $t->population, 10400);
check('plain year support', $t->unrest, 'loyal');

// Foundries: 15 make 71 infantry, 51 jets, 47 turrets, 14 tanks and 3,750 gold a year; a focus triples one kind.
$f = $s->with(['land' => ['foundry' => 15]]);
$t = $r->tick($f, new TickContext())->state;
check('foundry troops', [$t->units['infantry'] - 100, $t->units['jet'], $t->units['turret'], $t->units['tank']], [71, 51, 47, 14]);
$t = $r->tick($f, new TickContext('arm_tanks'))->state;
check('focus on tanks', $t->units['tank'], 42);  // 13.95 x 3 = 41.85
// Ore ridges speed the foundries by their share of the land, up to a quarter; gold is not sped
check('ridges 10 of 100', $r->modifier($s->with(['land' => ['ridge' => 10, 'foundry' => 90]]), 'production.tank'), 1.1);
check('ridges cap', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.infantry'), 1.25);
check('ridges leave gold', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.gold'), 1.0);
check('ridges leave spies', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.spy'), 1.0);

// Tech: 400 points give +20% output, tithes, attack and defence and -10% upkeep; the cap is 1,000 points
$tech = $s->with(['resources' => ['tech' => 400] + $s->resources]);
check('tech 400 output', $r->modifier($tech, 'production.gold'), 1.2);
check('tech 400 attack', $r->modifier($tech, 'attack'), 1.2);
check('tech 400 upkeep', $r->modifier($tech, 'upkeep.gold'), 0.9);
$tech = $s->with(['resources' => ['tech' => 5000] + $s->resources]);
check('tech cap', [$r->techLevel($tech), $r->modifier($tech, 'income'), $r->modifier($tech, 'upkeep.gold')], [1000, 1.5, 0.75]);
// Labs make a tech point each a year
check('labs', $r->tick($s->with(['land' => ['lab' => 15]]), new TickContext())->state->resources['tech'], 15);

// Coasts fall with support: rioting keeps 40% of their 12,990, so 5,196 + 18,750 + 21,950 = 45,896 gold;
// gold 2,000 + 45,896 + 5,183 - 13,735 = 39,344, and a good year lifts support one step
$t = $r->tick($s->with(['unrest' => 'rioting']), new TickContext())->state;
check('rioting coasts gold', $t->resources['gold'], 39344);
check('rioting eases', $t->unrest, 'uneasy');

// Tax drag: a 25% tithe slows growth by 40% (2.4% = 240); from 40% people stop coming
check('tithe 25 growth', $r->tick($s->with(['taxRate' => 25]), new TickContext())->state->population, 10240);
check('tithe 40 growth', $r->tick($s->with(['taxRate' => 40]), new TickContext())->state->population, 10000);
check('tithe 50 growth', $r->modifier($s->with(['taxRate' => 50]), 'growth'), 0.0);

// Hunger: no farms and no rations, 151 needed, so 10% of the people (1,000) are lost and no one grows; one step down
$hungry = $s->with(['resources' => ['gold' => 50000, 'food' => 0, 'tech' => 0], 'land' => ['coast' => 15]]);
$t = $r->tick($hungry, new TickContext())->state;
check('famine people', $t->population, 9000);
check('famine support', $t->unrest, 'uneasy');
// Hungry and unable to pay upkeep: two steps down
$broke = $hungry->with(['resources' => ['gold' => 0, 'food' => 0, 'tech' => 0], 'land' => ['city' => 15], 'taxRate' => 0]);
check('broke and hungry support', $r->tick($broke, new TickContext())->state->unrest, 'rioting');

// Twenty-one years with no actions stay fed and paid
$t = $s; for ($i = 0; $i < 21; $i++) { $t = $r->tick($t, new TickContext())->state; }
echo "after 21 years: ", json_encode(['gold' => $t->resources['gold'], 'rations' => $t->resources['food'], 'people' => $t->population, 'support' => $t->unrest, 'score' => $r->score($t)]), "\n";
check('21 years support', $t->unrest, 'loyal');

// Bad sections of the barony's own are refused
// What the class refuses in a config: its problems, or one line saying it was accepted
function refused(array $c): array { try { return ['accepted as ' . (new BaronyRuleset($c))->name()]; } catch (InvalidRulesetException $e) { return $e->problems; } }
$c = Rulesets::load('baronies', $dir);
$c['region_bonuses']['ruins'] = ['modifiers' => ['troops' => 1], 'max_share' => 0.1];
$c['region_bonuses']['coast'] = ['modifiers' => ['luck' => 1], 'max_share' => 2];
check('bad bonuses refused', refused($c), ['region_bonuses.ruins is not a known land type',
    'region_bonuses.coast.max_share must be a number above 0, at most 1', 'region_bonuses.coast.modifiers.luck is not a known modifier']);
$c = Rulesets::load('baronies', $dir);
$c['tech']['resource'] = 'mana';
$c['support_output']['coast'] = [1, 0.5];
$c['tax_drag']['above'] = -1;
check('bad tech, support and drag refused', refused($c), ['tech.resource is not a known resource',
    'support_output.coast must give 4 numbers of 0 or more, one per unrest level', 'tax_drag.above must be a whole number of 0 or more']);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/baronies/lang/en.php"), []);

[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', in_array('baronies', array_keys($ok), true), true);
// Bonuses in force: the barony's own rules are listed, and every modifier's parts multiply to its total.
// 5 of 15 regions are ore ridges (+25% troops at most), 200 tech points, a 25% tithe.
$bonus = sourcesAddUp($r, $s->with(['taxRate' => 25, 'resources' => ['tech' => 200] + $s->resources]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['region:ridge', 'tax', 'tech']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Overrun: a barony with no troops that can defend loses every region to a won battle, and its military but spies
$bare = $s->with(['units' => ['jet' => 5, 'spy' => 3]]);
$out = $r->battleOutcome('assault', ['won' => true], 0.2, $s, $bare);
check('overrun', [$out['defender']->totalLand(), $out['attacker']->totalLand(), $out['defender']->units, $out['destroyed']],
    [0, 30, ['spy' => 3], ['jet' => 5]]);
check('defended barony keeps land', $r->battleOutcome('assault', ['won' => true], 0.2, $s, $s)['defender']->totalLand() > 0, true);
check('battle lost keeps all', $r->battleOutcome('assault', ['won' => false], 0.2, $s, $bare)['defender']->totalLand(), 15);
if (method_exists($r, 'defeated')) {
    $d = $r->defeat();
    check('overrun barony falls', $r->defeated($out['defender']), ['state' => 'dead', 'reason' => 'overrun']);
    check('standing barony stays', $r->defeated($s), null);
    check('abdicate, start again next day', [$d['abdicate'], $d['restart']['allowed'], $d['restart']['cooldown_hours']],
        ['dead', true, 24]);
}

// Each round modifier the engine offers for the game (RealmForge 0.4) still loads and plays a day
$mods = roundModifiersWork($r, []);
if ($mods !== null) {
    check('round modifiers work', $mods, []);
}

// Its own names for the things and pages the engine names (RealmForge 0.4)
$names = namesWork($engine, 'baronies', "$dir/baronies/lang/en.php", [
    'term.empire' => 'barony', 'term.empires' => 'baronies', 'term.land' => 'regions', 'term.acre' => 'region',
    'term.acres' => 'regions', 'term.alliance' => 'compact', 'term.treaty' => 'treaty',
    'page.my_empire' => 'My barony', 'page.found' => 'Claim your barony', 'page.war' => 'Warfront',
    'page.diplomacy' => 'Treaties', 'page.market' => 'Region market', 'page.messages' => 'Dispatches',
    'page.rankings' => 'Barons\' standing', 'page.news' => 'Ash news', 'page.hall_of_fame' => 'Hall of Barons'
]);
check('names', $names ?? [], []);
check('themes', themeProblems($r, "$dir/baronies/lang/en.php", 'ember:serif charter:serif / ember'), []);

finish();
