<?php

declare(strict_types=1);

/**
 * Checks for the Ashen Baronies ruleset (rulesets/empire/baronies) against a RealmForge checkout: the package loads, a year
 * worked out by hand, the foundries (and the mix each baron sets) and ore ridges, river valleys, sun flats and the
 * weather, the tech level and its cap, coasts on the support ladder, the tax drag on growth, hunger and unpaid upkeep
 * on the support and morale meters, the shared tax, battles that end at a loss threshold, bombers and their carriers,
 * guerrilla bands, missiles and the waste they leave, paid support and morale, and that bad sections of the barony's
 * own and of the engine's are refused, and group attacks (the settings, a pool's shares worked by hand, and computer barons
 * joining).
 *
 *   php tests/empire/baronies.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/baronies.php";
require dirname(__DIR__) . "/lib/check.php";
require dirname(__DIR__) . "/lib/computer.php";
require dirname(__DIR__) . "/lib/group.php";
use RealmForge\Core\Rulesets;
use RealmForge\Core\Random;
use RealmForge\Core\GameError;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\Battle;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\TickReport;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\RulesetSchema;
use RealmForge\Rulesets\Baronies\BaronyRuleset;
$r = EmpireFamily::ruleset('baronies', $dir);
$s = $r->newEmpire([]);
check('start regions', $s->totalLand(), 15);
check('start people', $s->population, 10000);
check('package has no problems', Rulesets::problems($dir)['baronies'] ?? [], []);

/** What a tick produced, by target (gold, rations, tech, units). */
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

// One plain year, by hand:
//  produce: coasts 3 x 4330 + ridges 5 x 3750 + flats 5 x 4390 = 53,690 gold; farms 2 x 301 = 602 rations
//  tithes:  10,000 x 3.455 x 15% = 5,182.5 -> 5,183; the common fund takes 5% of that (259.15 -> 259), so 4,924 stay
//  upkeep:  15 regions x 913 + 100 infantry x 0.4 = 13,735; gold 2,000 + 53,690 + 4,924 - 13,735 = 46,879
//  feed:    10,000 x 0.015 + 100 x 0.01 = 151; rations 1,000 + 602 - 151 = 1,451; 5% spoil (72.55 -> 73) = 1,378
//  grow:    4% of 10,000 = 400 (shelter for 15,000)
$report = $r->tick($s, new TickContext());
$t = $report->state;
check('plain year gold', $t->resources['gold'], 46879);
check('plain year rations', $t->resources['food'], 1378);
check('plain year people', $t->population, 10400);
check('plain year support', $t->unrest, 'loyal');
check('shared tax into the common fund', $report->pools(), ['commons' => 259]);
check('shared tax follows the round\'s rate',
    $r->tick($s, new TickContext(world: new \RealmForge\Engine\World(sharedTaxRate: 0.08)))->pools(), ['commons' => 414]);  // 5,183 x 8% = 414.64, kept whole

// Foundries: 15 make 71 infantry, 51 jets, 47 turrets, 14 tanks and 3,750 gold a year at the starting 15% to each kind of troop.
$f = $s->with(['land' => ['foundry' => 15]]);
$t = $r->tick($f, new TickContext())->state;
check('foundry troops', [$t->units['infantry'] - 100, $t->units['jet'], $t->units['turret'], $t->units['tank']], [71, 51, 47, 14]);
check('foundry gold', produced($r->tick($f, new TickContext()))['gold'], 3750);  // 15 x 625 x 40%
check('foundry mix starts at 15% each', $r->setting($f, 'foundry_mix'), ['infantry' => 15, 'jet' => 15, 'turret' => 15, 'tank' => 15]);
// A baron sets the mix: all tanks (15 x 6.2 = 93 and no gold), or half infantry and a quarter jets (15 x 31.6 x 50% = 237,
// 15 x 22.667 x 25% = 85, and 15 x 625 x 25% = 2,343.75 -> 2,344 gold)
$tanks = $r->tick($f->with(['settings' => ['foundry_mix' => ['tank' => 100]]]), new TickContext());
check('foundries all tanks', produced($tanks), ['tank' => 93]);
$mixed = $r->tick($f->with(['settings' => ['foundry_mix' => ['infantry' => 50, 'jet' => 25]]]), new TickContext());
check('foundries half infantry, a quarter jets', produced($mixed), ['gold' => 2344, 'infantry' => 237, 'jet' => 85]);
// the ridges still speed troops, not gold: 10 ridges and 90 foundries (+10%) at 100% infantry make 90 x 31.6 x 1.1 = 3,128.4 -> 3,128
$ridged = $r->tick($s->with(['land' => ['ridge' => 10, 'foundry' => 90], 'settings' => ['foundry_mix' => ['infantry' => 100]]]),
    new TickContext());
check('ridges speed a mixed foundry', [produced($ridged)['infantry'], produced($ridged)['gold']], [3128, 37500]);  // gold: 10 x 3750
// Ore ridges speed the foundries by their share of the land, up to a quarter; gold is not sped
check('ridges 10 of 100', $r->modifier($s->with(['land' => ['ridge' => 10, 'foundry' => 90]]), 'production.tank'), 1.1);
check('ridges cap', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.infantry'), 1.25);
check('ridges leave gold', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.gold'), 1.0);
check('ridges leave spies', $r->modifier($s->with(['land' => ['ridge' => 60, 'foundry' => 40]]), 'production.spy'), 1.0);

// Tech: a level of 400 (120 points on 15 regions, against a basis of 50) gives +20% output, tithes, attack and defence
// and -10% upkeep; the cap is a level of 1,000
$tech = $s->with(['resources' => ['tech' => 120] + $s->resources]);
check('tech 400 output', $r->modifier($tech, 'production.gold'), 1.2);
check('tech 400 attack', $r->modifier($tech, 'attack'), 1.2);
check('tech 400 upkeep', $r->modifier($tech, 'upkeep.gold'), 0.9);
$tech = $s->with(['resources' => ['tech' => 5000] + $s->resources]);
check('tech cap', [$r->techLevel($tech), $r->modifier($tech, 'income'), $r->modifier($tech, 'upkeep.gold')], [1000, 1.5, 0.75]);
// Labs make a tech point each a year
check('labs', $r->tick($s->with(['land' => ['lab' => 15]]), new TickContext())->state->resources['tech'], 15);

// Coasts fall with support: rioting keeps 40% of their 12,990, so 5,196 + 18,750 + 21,950 = 45,896 gold;
// gold 2,000 + 45,896 + 4,924 (after the common fund's 259) - 13,735 = 39,085. Support 40 (rioting: 25 to 59) and
// a good year gives back 20, so 60 is uneasy
$t = $r->tick($s->with(['unrest' => 'rioting', 'meters' => ['support' => 40.0, 'morale' => 100.0]]), new TickContext())->state;
check('rioting coasts gold', $t->resources['gold'], 39085);
check('rioting eases', [$t->meters['support'], $t->unrest], [60.0, 'uneasy']);
// The ladder from the support meter: 90 loyal, 60 uneasy, 25 rioting, less civil war; each year gives back 20
$ladder = [];
foreach ([100, 70, 69, 40, 39, 5, 4] as $support) {
    $ladder[] = $r->tick($s->with(['meters' => ['support' => (float)$support, 'morale' => 100.0]]), new TickContext())->state->unrest;
}
// support after the year: 100, 90, 89, 60, 59, 25, 24
check('support ladder after a good year', $ladder, ['loyal', 'loyal', 'uneasy', 'uneasy', 'rioting', 'rioting', 'civil_war']);

// Tax drag: a 25% tithe slows growth by 40% (2.4% = 240); from 40% people stop coming
check('tithe 25 growth', $r->tick($s->with(['taxRate' => 25]), new TickContext())->state->population, 10240);
check('tithe 40 growth', $r->tick($s->with(['taxRate' => 40]), new TickContext())->state->population, 10000);
check('tithe 50 growth', $r->modifier($s->with(['taxRate' => 50]), 'growth'), 0.0);

// Hunger: no farms and no rations, 151 needed, so 10% of the people (1,000) are lost and no one grows. Support loses 45
// and gains 20 back (100 -> 75: uneasy); morale loses 40 and gains 20 (80)
$hungry = $s->with(['resources' => ['gold' => 50000, 'food' => 0, 'tech' => 0], 'land' => ['coast' => 15]]);
$t = $r->tick($hungry, new TickContext())->state;
check('famine people', $t->population, 9000);
check('famine support', [$t->meters['support'], $t->unrest], [75.0, 'uneasy']);
check('famine morale', $t->meters['morale'], 80.0);
// Hungry and unable to pay upkeep: support loses 90 and gains 20 (30: rioting), morale loses 100 and gains 20 (20)
$broke = $hungry->with(['resources' => ['gold' => 0, 'food' => 0, 'tech' => 0], 'land' => ['city' => 15], 'taxRate' => 0]);
$t = $r->tick($broke, new TickContext())->state;
check('broke and hungry support', [$t->meters['support'], $t->unrest, $t->meters['morale']], [30.0, 'rioting', 20.0]);
// Unpaid alone: support 100 - 45 + 20 = 75 and morale 100 - 60 + 20 = 60
$unpaid = $s->with(['resources' => ['gold' => 0, 'food' => 100000, 'tech' => 0], 'land' => ['city' => 15], 'taxRate' => 0]);
$t = $r->tick($unpaid, new TickContext())->state;
check('unpaid support and morale', [$t->meters['support'], $t->meters['morale']], [75.0, 60.0]);
// Morale sets how hard the troops fight: half strength with none, 0.5 + 0.5 x morale / 100 between
check('army morale', array_map(static fn (int $m): float => $r->battleMorale($s->with(['meters' => ['morale' => (float)$m]])),
    [100, 80, 20, 0]), [1.0, 0.9, 0.6, 0.5]);
// A feast pays 10,000 gold for 10 support points, a bounty the same for morale (the engine takes the gold and the turns)
$ctx = new ActionContext(1_000_000, new class implements Random { public function between(float $min, float $max): float { return $min; } });
$low = $s->with(['meters' => ['support' => 40.0, 'morale' => 55.0]]);
check('feast', $r->perform('feast', $low, null, ['amount' => 3], $ctx)->self->meters, ['support' => 70.0, 'morale' => 55.0]);
check('feast stops at 100', $r->perform('feast', $low, null, ['amount' => 10], $ctx)->self->meters['support'], 100.0);
check('bounty', $r->perform('bounty', $low, null, ['amount' => 2], $ctx)->self->meters, ['support' => 40.0, 'morale' => 75.0]);
check('feast and bounty cost gold, no turns', [$r->rulesetActions()['feast']['cost'], $r->rulesetActions()['feast']['turns'],
    $r->rulesetActions()['bounty']['cost'], $r->rulesetActions()['bounty']['turns']], [['gold' => 10000], [0, 0], ['gold' => 10000], [0, 0]]);

// Twenty-one years with no actions stay fed and paid
$t = $s; for ($i = 0; $i < 21; $i++) { $t = $r->tick($t, new TickContext())->state; }
echo "after 21 years: ", json_encode(['gold' => $t->resources['gold'], 'rations' => $t->resources['food'], 'people' => $t->population, 'support' => $t->unrest, 'score' => $r->score($t)]), "\n";
check('21 years support', $t->unrest, 'loyal');

// River valleys switch between gold and rations as the baron sets: all gold is 3,125 and all rations 750 a valley;
// at the starting fifth in rations 10 valleys make 25,000 gold and 1,500 rations
$rivers = $s->with(['land' => ['river' => 10]]);
check('river valleys at the start', produced($r->tick($rivers, new TickContext())), ['food' => 1500, 'gold' => 25000]);
check('river valleys all gold', produced($r->tick($rivers->with(['settings' => ['river_mix' => ['food' => 0]]]), new TickContext())),
    ['gold' => 31250]);
check('river valleys all rations', produced($r->tick($rivers->with(['settings' => ['river_mix' => ['food' => 100]]]), new TickContext())),
    ['food' => 7500]);

// Sun flats swing with the weather, which reaches them as the +weather bonus (events give it to every baron for a day):
// 10 flats make 43,900 gold; a heatwave (+30%) 57,070, a dust storm (-35%) 28,535; coasts do not notice
$flats = $s->with(['land' => ['desert' => 10, 'coast' => 10]]);
$gold = static fn (EmpireState $e): int => produced($r->tick($e, new TickContext()))['gold'];
check('flats in fair weather', $gold($flats), 43900 + 43300);
check('flats in a heatwave', $gold($flats->with(['effects' => ['+weather' => 0.3]])), 57070 + 43300);
check('flats in a dust storm', $gold($flats->with(['effects' => ['+weather' => -0.35]])), 28535 + 43300);
check('flats under a storm of 150%', $gold($flats->with(['effects' => ['+weather' => -1.5]])), 43300);  // never below nothing
check('flats and support together', $gold($flats->with(['effects' => ['+weather' => 0.3], 'unrest' => 'uneasy'])), 57070 + 30310);  // coasts at 70%
// The weather's odds balance: weights 2, 3, 3, 2 on +0.30, +0.15, -0.15 and -0.35 average -0.01
$weather = $r->feature('events')['list'];
$odds = 0.0;
$weights = 0;
foreach ($weather as $e) {
    $odds += $e['weight'] * $e['effects']['modifiers']['+weather'];
    $weights += $e['weight'];
}
check('weather averages out', round($odds / $weights, 6), -0.01);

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
$c = Rulesets::load('baronies', $dir);
$c['tech']['land_basis'] = 0;
$c['tech']['modifiers']['luck'] = 1.0;
$c['win_points'] = ['resource' => 'mana', 'types' => ['guerrilla' => 5, 'cinder' => 5, 'assault' => 0, 'raid' => 5], 'per_regions' => 0];
check('bad land basis and win points refused', refused($c), ['tech.land_basis must be a whole number of regions, 1 or more',
    'tech.modifiers.luck is not a known modifier', 'win_points.resource is not a known resource',
    'win_points.types.guerrilla must be an attack type that fights for land', 'win_points.types.cinder must be an attack type that fights for land',
    'win_points.types.assault must be a whole number of points, 1 or more', 'win_points.types.raid must be an attack type that fights for land',
    'win_points.per_regions must be a whole number of regions, 1 or more']);
$c = Rulesets::load('baronies', $dir);
$c['win_points'] = ['resource' => 'tech', 'types' => []];
check('win points that do not count are refused', refused($c), ['win_points.resource must have a weight above 0 under score.resources',
    'win_points.types must name at least one attack type']);

$c = Rulesets::load('baronies', $dir);
$c['weather_output']['ruins'] = 1.0;
$c['army_morale'] = ['meter' => 'courage', 'floor' => 0];
$c['army_scaling']['assault'] = ['per_region' => 0, 'max' => 0.5];
$c['army_scaling']['raid'] = ['per_region' => 0.01, 'max' => 2];
check('bad weather, morale and scaling refused', refused($c), ['weather_output.ruins is not a known land type',
    'army_morale.meter must name a meter', 'army_morale.floor must be a number above 0, at most 1',
    'army_scaling.assault.per_region must be a number above 0', 'army_scaling.assault.max must be a number of 1 or more',
    'army_scaling.raid is not a known attack type']);
$c = Rulesets::load('baronies', $dir);
$c['missiles']['assault'] = ['people' => 1];
$c['missiles']['cinder'] = ['land' => ['share' => 0, 'becomes' => 'ruins'], 'people' => 0, 'resources' => ['mana' => 1, 'food' => -1],
    'effects' => [['side' => 'self', 'modifier' => 'luck', 'value' => 0, 'minutes' => 0]], 'shape' => 1];
$c['missiles']['venom'] = [];
$c['interception'] = ['unit' => 'wall', 'rate' => 0, 'max' => 2];
check('bad missiles and interception refused', refused($c), [
    'missiles.cinder.shape is not a known setting', 'missiles.cinder.land.share must be a number above 0',
    'missiles.cinder.land.becomes must be a land type', 'missiles.cinder.people must be a number above 0',
    'missiles.cinder.resources.mana is not a known resource', 'missiles.cinder.resources.food must be a number above 0',
    'missiles.cinder.effects.0.side must be attacker or defender', 'missiles.cinder.effects.0.modifier is not a known modifier',
    'missiles.cinder.effects.0.value must be a multiplier above 0', 'missiles.cinder.effects.0.minutes must be a whole number of 1 or more',
    'missiles.venom must do something: land, people, resources or effects', 'missiles.assault must be an attack type with no battle',
    'interception.unit must be a unit',
    'interception.rate must be a number above 0', 'interception.max must be a number above 0, at most 1']);
// the engine's own sections stay in the engine's shape: the engine refuses a bank, pool, shared tax, raider or event gone wrong
$c = Rulesets::load('baronies', $dir);
$c['shared_tax']['pool'] = 'treasury';
$c['bank']['accounts']['savings']['to'] = 'nowhere';
$c['events']['list']['heatwave']['weight'] = 0;
check('bad engine sections refused', count(refused($c)) >= 3 && !str_starts_with(refused($c)[0], 'accepted'), true);
check('the sections the engine reads are all there', array_map(static fn (string $k): bool => $r->feature($k) !== null,
    ['pools', 'shared_tax', 'bank', 'raiders', 'events', 'meters', 'empire_settings']), [true, true, true, true, true, true, true]);
check('shared tax and bank shape', [array_keys($r->feature('pools')), $r->feature('shared_tax')['pool'], $r->feature('shared_tax')['of'],
    array_keys($r->feature('bank')['accounts']), array_keys($r->feature('bank')['holdings']), array_keys($r->feature('raiders')['camps'])],
    [['commons'], 'commons', 'income', ['savings'], ['bond'], ['ashgang', 'dustriders', 'ironwarband']]);

// Everything the game names has wording of its own, and the weather and the news are voiced
$lang = require "$dir/baronies/lang/en.php";
$named = static fn (string $kind, string $key): bool => isset($lang["$kind.$key"]) || isset($lang["name.$key"]);
$missing = [];
$kinds = ['resource' => array_keys($r->resources()), 'land_type' => array_keys($r->landTypes()), 'unit' => array_keys($r->units()),
    'attack_type' => array_keys($r->attackTypes()), 'op' => array_keys($r->ops()), 'action' => array_keys($r->rulesetActions()),
    'setting' => array_keys($r->empireSettings()), 'meter' => array_keys($r->meters()), 'pool' => array_keys($r->feature('pools')),
    'account' => array_keys($r->feature('bank')['accounts']), 'holding' => array_keys($r->feature('bank')['holdings']),
    'camp' => array_keys($r->feature('raiders')['camps']), 'event' => array_keys($r->feature('events')['list'])];
foreach ($kinds as $kind => $keys) {
    foreach ($keys as $key) {
        if (!$named($kind, $key)) {
            $missing[] = "$kind.$key";
        }
    }
}
foreach (array_keys($r->feature('events')['list']) as $key) {
    foreach (['headline', 'outcome'] as $line) {
        if (!isset($lang["$line.$key"])) {
            $missing[] = "$line.$key";
        }
    }
}
foreach (['modifier.weather', 'name.population'] as $key) {
    if (!isset($lang[$key])) {
        $missing[] = $key;
    }
}
check('every name and weather line is worded', $missing, []);
check('no old focus lines left', array_values(array_filter(array_keys($lang), static fn (string $k): bool => str_starts_with($k, 'action.arm_'))), []);

// The wording uses only the placeholders the engine fills
check('placeholders filled', unfilledPlaceholders($engine, "$dir/baronies/lang/en.php"), []);

// engines before 0.7 also ask whether the files match a tested version ($verify, $tested); from 0.7 only the folder counts
$offeredArgs = (new ReflectionMethod(Rulesets::class, 'offered'))->getNumberOfParameters() > 1 ? [false, [], $dir] : [$dir];
[$ok, $why] = Rulesets::offered(...$offeredArgs);
check('offered to a server', in_array('baronies', array_keys($ok), true), true);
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
// Only an attack for land overruns: a guerrilla band takes 5% of the gold and rations of a barony with no army, never its
// tech points or what is in the bank (safe stores), and leaves its land and troops
$stores = $s->with(['units' => ['jet' => 5, 'spy' => 3], 'resources' => ['gold' => 2000, 'food' => 1000, 'tech' => 400, 'deposits' => 5000]]);
$out = $r->battleOutcome('guerrilla', ['won' => true], 0.05, $s, $stores);
check('guerrilla takes gold and rations only', [$out['gains'], $out['defender']->resources, $out['defender']->totalLand(),
    $out['defender']->units], [['gold' => 100, 'food' => 50], ['gold' => 1900, 'food' => 950, 'tech' => 400, 'deposits' => 5000], 15,
    ['jet' => 5, 'spy' => 3]]);

// Tech is counted per land against a basis of 50 regions, where a level is the points held; twice the land halves it.
// 400 points on 50 regions are a level of 400: output and tithes +20% (400 x 0.05%), upkeep -10% (400 x 0.025%, so 0.9),
// and the rations' spoilage -20% (x 0.8). 120 points on 15 regions are a level of 400 too (120 x 50 / 15)
$wide = static fn (int $regions, int $points): EmpireState => $s->with(['land' => ['coast' => $regions],
    'resources' => ['tech' => $points] + $s->resources]);
$rounded = static fn (EmpireState $e, string $name): float => round($r->modifier($e, $name), 6);
check('tech 120 on 15 regions: level 400', [$r->techLevel($wide(15, 120)), $rounded($wide(15, 120), 'income')], [400, 1.2]);
check('tech 400 on 50 regions: level 400', [$r->techLevel($wide(50, 400)), $rounded($wide(50, 400), 'income'),
    $rounded($wide(50, 400), 'production.gold'), $rounded($wide(50, 400), 'upkeep.gold'), $rounded($wide(50, 400), 'decay.food')],
    [400, 1.2, 1.2, 0.9, 0.8]);
check('tech 800 on 200 regions: level 200', [$r->techLevel($wide(200, 800)), $rounded($wide(200, 800), 'attack'), $rounded($wide(200, 800), 'defence')],
    [200, 1.1, 1.1]);
check('tech 400 on 5 regions: past the cap', [$r->techLevel($wide(5, 400)), $rounded($wide(5, 400), 'income'),
    $rounded($wide(5, 400), 'upkeep.gold'), $rounded($wide(5, 400), 'decay.food')], [1000, 1.5, 0.75, 0.5]);
check('tech 1,500 on 300 regions: level 250', [$r->techLevel($wide(300, 1500)), $rounded($wide(300, 1500), 'income')], [250, 1.125]);
check('tech 0 changes nothing', [$r->techLevel($wide(100, 0)), $r->modifier($wide(100, 0), 'decay.food')], [0, 1.0]);
// Waste counts as land, so it dilutes tech like any region: 15 regions and 15 of waste are 30
check('waste dilutes tech', $r->techLevel($s->with(['land' => ['coast' => 15, 'waste' => 15], 'resources' => ['tech' => 120] + $s->resources])), 200);

// Tech cuts what the rations lose to spoilage: 1,000 rations, 151 eaten (10,000 people x 0.015 + 100 infantry x 0.01), 849 left.
// With no tech 5% spoils, 42.45 -> 42, leaving 807. 120 points on 15 regions, a level of 400, spoil 4% (33.96 -> 34, leaving 815); the
// cap of 1,000 halves it to 2.5% (21.225 -> 21, leaving 828); 120 points on 100 regions (level 60) spoil 4.85% (41.18 -> 41, leaving 808)
$dry = static fn (int $regions, int $points): int => $r->tick($s->with(['land' => ['coast' => $regions],
    'resources' => ['gold' => 1000000, 'food' => 1000, 'tech' => $points, 'deposits' => 0, 'wins' => 0]]),
    new TickContext())->state->resources['food'];
check('spoilage with no tech', $dry(15, 0), 807);
check('spoilage with 120 tech on 15 regions', $dry(15, 120), 815);
check('spoilage at the tech cap', $dry(15, 1000), 828);
check('spoilage with 120 tech on 100 regions', $dry(100, 120), 808);
// the bonuses panel names the tech rule's part in the spoilage as it does for the rest
$parts = array_values(array_filter($r->modifierSources($wide(100, 120)), static fn (array $p): bool => $p['key'] === 'tech'));
check('tech lists its spoilage cut', [count($parts), round($parts[0]['modifiers']['decay.food'] ?? 0.0, 6)], [1, 0.97]);

// Win points: a battle won for land earns the attack type's points, the full amount for a first hit and the cut share for a
// repeat on the same target (the share the engine passes is the type's share, halved for each repeat that day), for every 2
// regions the target held. Assault 40 (share 0.2), strike 20 (0.1) and siege 50 (0.25), so against a new barony of 15 regions
// 300, 150 and 375; none for a lost battle, a guerrilla raid or a missile. They are not listed
// among the gains, which the battle report counts as land or goods taken.
$earned = static fn (string $type, float $share, bool $won = true, ?EmpireState $from = null): int =>
    $r->battleOutcome($type, ['won' => $won], $share, $from ?? $s, $s)['attacker']->resources['wins'] ?? 0;
check('win points: assault, strike, siege', [$earned('assault', 0.2), $earned('strike', 0.1), $earned('siege', 0.25)], [300, 150, 375]);
check('win points: a repeat hit earns half, then a quarter', [$earned('assault', 0.1), $earned('assault', 0.05), $earned('siege', 0.125),
    $earned('strike', 0.025)], [150, 75, 188, 38]);
check('win points: none for a lost battle, a raid or a missile', [$earned('assault', 0.2, false), $earned('guerrilla', 0.05),
    $r->battleOutcome('venom', ['won' => true, 'roll' => 0.9], 0.15, $s, $s)['attacker']->resources['wins'] ?? 0], [0, 0, 0]);
$veteran = $s->with(['resources' => ['wins' => 100] + $s->resources]);
check('win points add up', $earned('assault', 0.2, true, $veteran), 400);
// a bigger target is worth more: an assault on 150 regions earns 40 x 150 / 2
$big = $s->with(['land' => ['coast' => 150]]);
check('win points grow with the target', $r->battleOutcome('assault', ['won' => true], 0.2, $s, $big)['attacker']->resources['wins'] ?? 0, 3000);
$won = $r->battleOutcome('assault', ['won' => true], 0.2, $s, $s);
check('win points are not counted as taken', [array_keys($won['gains']), $won['defender']->resources['wins'] ?? 0, $won['attacker']->totalLand()],
    [['ridge', 'desert'], 0, 17]);
// the overrun of an army-less barony pays its points as well: 15 regions' worth of land and the assault's 300 points
$bared = $r->battleOutcome('assault', ['won' => true], 0.2, $s, $bare);
check('an overrun earns win points too', [$bared['attacker']->resources['wins'] ?? 0, $bared['attacker']->totalLand()], [300, 30]);
// a battle won against a barony beneath the score range (30% of the attacker's) takes nothing and earns nothing, even an
// overrun: the engine lifts the range at war, and every attack here needs a war
$giant = $s->with(['land' => ['coast' => 500]]);
$low = $r->battleOutcome('assault', ['won' => true], 0.2, $giant, $s);
$lowBare = $r->battleOutcome('assault', ['won' => true], 0.2, $giant, $bare);
check('a won battle beneath the score range takes nothing', [$r->beneath($giant, $s), $r->beneath($s, $giant), $low['attacker']->totalLand(),
    $low['attacker']->resources['wins'] ?? 0, $lowBare['attacker']->totalLand(), $lowBare['defender']->totalLand()], [true, false, 500, 0, 500, 15]);
// each win point is a point of score: 1,500 for the regions, 100 for the people, 100 for the infantry, and the points
check('win points in the score', [$r->score($s), $r->score($veteran), $r->score($s->with(['resources' => ['wins' => 250] + $s->resources]))],
    [1700, 1800, 1950]);
// a group's members get each its strength's share, three quarters of it: a 40-point win split 380 to 320 gives 16 and 13
check('win points shared in a group by strength', groupSplit(['wins' => 40], ['a' => 380.0, 'b' => 320.0], 0.75), ['a' => ['wins' => 16], 'b' => ['wins' => 13]]);
// they are earned in battle: sent as aid or in a deal they do not arrive, and the rest does
$sent = $r->onTransfer(['gold' => 500, 'wins' => 30, 'tech' => 5], $veteran, $s, 'aid');
check('win points cannot be sent as aid', [$sent['goods'], $sent['to']], [['gold' => 500, 'tech' => 5], $s]);
check('win points are safe and stay off the markets', [$r->resources()['wins']['safe'], $r->resources()['wins']['trade']], [true, false]);
check('a raid cannot take win points', $r->battleOutcome('guerrilla', ['won' => true], 0.05, $s, $veteran)['defender']->resources['wins'], 100);

// Battles that end at a loss threshold: the dice give their middle number, so a battle is exact. Even strength loses 5% of
// the troops each round, so 100 against 100 infantry fights to the 15% of an assault in 3 rounds (5, 5 and 5 lost: 4.75 and
// 4.5 round up); the others are shorter or longer by their own threshold
$dice = new class implements Random { public function between(float $min, float $max): float { return ($min + $max) / 2; } };
$battle = new Battle($r, $dice);
$army = $s->with(['units' => ['infantry' => 100]]);
$fight = static function (string $type) use ($battle, $s, $army): array {
    $b = $battle->fight($s, ['infantry' => 100], $army, $type);
    return [$b['rounds'], $b['attacker_losses']['infantry'] ?? 0, $b['defender_losses']['infantry'] ?? 0, $b['won']];
};
check('assault: 3 rounds to 15%', $fight('assault'), [3, 15, 15, false]);
// strike (110% attack, ends at 10%): round 1 loses 5 and 6 (4.55 and 5.5), round 2 loses 4 and 5 (4.27 and 5.23): 2 rounds,
// 9 and 11 lost, and 214.5 against 194 wins
check('strike: 2 rounds to 10%', $fight('strike'), [2, 9, 11, true]);
// siege (85% attack, ends at 20%): losses of 6 and 4, 6 and 4, 5 and 4, 5 and 4 over 4 rounds (22 and 16); 310.25 against 376 loses
check('siege: 4 rounds to 20%', $fight('siege'), [4, 22, 16, false]);
check('battle thresholds', [$r->combat()['retreat'], $r->attackTypes()['strike']['retreat'], $r->attackTypes()['siege']['retreat'],
    isset($r->attackTypes()['assault']['retreat'])], [0.15, 0.1, 0.2, false]);

// Bombers fly only as far as carriers take them: one carrier for every 5, and with none they stay out of the battle
check('bombers with carriers', $battle->escorted(['bomber' => 12, 'carrier' => 2, 'infantry' => 5]), ['bomber' => 10, 'carrier' => 2, 'infantry' => 5]);
check('bombers without carriers', $battle->escorted(['bomber' => 12, 'infantry' => 5]), ['infantry' => 5]);
check('bomber attack', $battle->power(['bomber' => 10], ['infantry' => 100], 'attack', $s), 60.0);  // 10 x 6
$alone = $battle->fight($s, ['bomber' => 25], $army, 'assault');
$flown = $battle->fight($s, ['bomber' => 25, 'carrier' => 5], $army, 'assault');
check('25 bombers need carriers', [$alone['rounds'], $alone['won'], $flown['won']], [0, false, true]);

// Guerrilla bands: attack power x (1 + 1% per troop per region of the target), up to double. 300 infantry on 15 regions is 20
// a region (x1.2); spies and missiles are not troops; 3,000 is 200 a region and capped at 2
$big = static fn (array $units): EmpireState => $s->with(['units' => $units]);
check('guerrilla vs 300 troops', $r->attackPower('guerrilla', 100.0, $s, $big(['infantry' => 300, 'spy' => 50, 'cinder_missile' => 4])), 120.0);
check('guerrilla vs 3,000 troops', $r->attackPower('guerrilla', 100.0, $s, $big(['infantry' => 3000])), 200.0);
check('assault not scaled', $r->attackPower('assault', 100.0, $s, $big(['infantry' => 3000])), 100.0);
check('guerrilla fights infantry and tanks only', $battle->fight($s, ['infantry' => 100], $big(['infantry' => 100, 'turret' => 100, 'jet' => 20]),
    'guerrilla')['defenders'], ['infantry' => 100]);

// Missiles: no battle, used up, and each a share of the target. 100 regions (40 coasts, 30 ridges, 20 flats, 10 farms),
// 10,000 people, 1,000 rations. The dice roll must pass the target's turrets to hit.
$target = $s->with(['land' => ['coast' => 40, 'ridge' => 30, 'desert' => 20, 'farm' => 10], 'units' => ['infantry' => 100]]);
$hit = ['won' => true, 'roll' => 0.9];
// cinder, 8%: 3 + 2 + 1 + 0 regions (3.2, 2.4, 1.6, 0.8 rounded down) become waste; 10% of the people (8% x 1.25) die;
// the attacker's income falls to 90% for a day
$out = $r->battleOutcome('cinder', $hit, 0.08, $s, $target);
check('cinder lays land waste', [$out['defender']->land, $out['defender']->totalLand(), $out['destroyed'], $out['defender']->population],
    [['coast' => 37, 'ridge' => 28, 'desert' => 19, 'farm' => 10, 'waste' => 6], 100, ['coast' => 3, 'ridge' => 2, 'desert' => 1, 'population' => 1000], 9000]);
check('cinder sanction', $out['effects'], [['side' => 'attacker', 'modifier' => 'income', 'value' => 0.9, 'minutes' => 1440]]);
check('cinder leaves the attacker alone', $out['attacker'], $s);
// a second one the same day takes half as much: 1 + 1 + 0 + 0 regions, and 5% of the people
$again = $r->battleOutcome('cinder', $hit, 0.04, $s, $out['defender']);
check('cinder again', [$again['defender']->land, $again['defender']->population],
    [['coast' => 36, 'ridge' => 27, 'desert' => 19, 'farm' => 10, 'waste' => 8], 8550]);  // 9,000 x 5% = 450; waste is not hit
// venom, 15%: the people only
$out = $r->battleOutcome('venom', $hit, 0.15, $s, $target);
check('venom kills people only', [$out['defender']->population, $out['defender']->land === $target->land, $out['destroyed'], $out['effects']],
    [8500, true, ['population' => 1500], []]);
// blight, 40%: 400 of the 1,000 rations spoil and 5% of the people (40% x 0.125) die; the target's growth halves for a day
$out = $r->battleOutcome('blight', $hit, 0.4, $s, $target);
check('blight spoils rations', [$out['defender']->resources['food'], $out['defender']->population, $out['destroyed']],
    [600, 9500, ['population' => 500, 'food' => 400]]);
check('blight halves growth', $out['effects'], [['side' => 'defender', 'modifier' => 'growth', 'value' => 0.5, 'minutes' => 1440]]);
// turrets shoot missiles down: 2% for each turret per region, up to 50%. 500 turrets on 100 regions is 10%: a roll of 0.05
// is shot down (the launch is still condemned), 0.1 gets through
$shielded = $target->with(['units' => ['infantry' => 100, 'turret' => 500]]);
check('interception chance', [$r->interceptChance($target), $r->interceptChance($shielded),
    $r->interceptChance($target->with(['units' => ['turret' => 5000]]))], [0.0, 0.1, 0.5]);
$out = $r->battleOutcome('cinder', ['won' => true, 'roll' => 0.05], 0.08, $s, $shielded);
check('missile shot down', [$out['defender'] === $shielded, $out['destroyed'], count($out['effects'])], [true, [], 1]);
check('missile that gets through', $r->battleOutcome('cinder', ['won' => true, 'roll' => 0.1], 0.08, $s, $shielded)['defender']->land['waste'], 6);
// a missile does not overrun an undefended barony
$out = $r->battleOutcome('cinder', $hit, 0.08, $s, $target->with(['units' => ['jet' => 5]]));
check('missile does not overrun', [$out['defender']->totalLand(), $out['defender']->units], [100, ['jet' => 5]]);
// how each missile is launched
$types = $r->attackTypes();
check('missile launches', array_map(static fn (string $t): array => [$types[$t]['battle'], $types[$t]['consumes'], $types[$t]['daily'], $types[$t]['counts']],
    ['cinder', 'venom', 'blight']), [[false, ['cinder_missile' => 1], 1, false], [false, ['venom_missile' => 1], 2, false],
    [false, ['blight_missile' => 1], 2, false]]);
check('missiles never lent or sold', array_map(static fn (string $u): array => [$r->units()[$u]['lends'], $r->units()[$u]['sell']],
    ['cinder_missile', 'venom_missile', 'blight_missile']), [[false, 0], [false, 0], [false, 0]]);
check('arms market limits', $r->military()['market'], ['cinder_missile' => 20, 'venom_missile' => 40, 'blight_missile' => 40]);

// Waste, and clearing it: an acre of waste becomes any kind of region for 500 gold, up to 500 at a time (the engine takes
// the gold); it can't be chosen as a type to settle or to clear into
$wasted = $s->with(['land' => ['coast' => 3, 'waste' => 12]]);
$cleared = $r->perform('clear_waste', $wasted, null, ['item' => 'ridge', 'amount' => 5], $ctx);
check('clear waste', [$cleared->self->land, $cleared->result], [['coast' => 3, 'waste' => 7, 'ridge' => 5],
    ['converted' => ['from' => 'waste', 'to' => 'ridge', 'acres' => 5]]]);
check('clear more than there is', $r->perform('clear_waste', $wasted, null, ['item' => 'farm', 'amount' => 20], $ctx)->self->land,
    ['coast' => 3, 'waste' => 0, 'farm' => 12]);
$why = [];
foreach ([[$s, 'coast'], [$wasted, 'waste']] as [$from, $item]) {
    try {
        $r->perform('clear_waste', $from, null, ['item' => $item, 'amount' => 1], $ctx);
        $why[] = 'cleared';
    } catch (GameError $e) {
        $why[] = $e->key;
    }
}
check('nothing to clear, no clearing into waste', $why, ['nothing_to_convert', 'bad_item']);
check('waste is not land to buy or settle, and costs nothing', [$r->landTypes()['waste']['settle'], $r->landTypes()['waste']['housing'],
    isset($r->landTypes()['waste']['upkeep']), $r->rulesetActions()['clear_waste']['items'], $r->rulesetActions()['clear_waste']['cost']],
    [false, 0, false, ['coast', 'ridge', 'desert', 'farm', 'river', 'foundry', 'city', 'lab'], ['gold' => 500]]);
$waste = $r->tick($s->with(['land' => ['waste' => 10]]), new TickContext());
check('waste makes and shelters nothing', [produced($waste), $r->capacity($s->with(['land' => ['waste' => 10]]))], [[], 0]);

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
// The land market: a daily share for each baron, starting again at midnight UTC, and a refill that covers a dozen barons' shares
$lm = $r->landMarket();
check('the land market gives each baron 150 regions a day and refills enough for twelve', [$lm['max_per_turn'], $lm['window_minutes'] ?? null,
    $lm['refill_per_day'] >= 12 * $lm['max_per_turn'], $lm['stock'] <= $lm['max_stock']], [150, 1440, true, true]);

// Every region, troop, mission, attack and store has its picture, and the files keep to the engine's limits
pictureChecks($r, 'baronies', $dir);

// Computer barons (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names.
$cfg = Rulesets::load('baronies', $dir);
computerNameChecks($cfg);

// The baron's own strategy class (src/BaronyStrategy.php, RealmForge 0.6): the feast, the bounty, clearing waste and the
// scouting of a camp, in states built the way GET /api/v1/me shows them; the war before an attack and the spies' ops are the
// engine's own play on this game's config.
if (computerEngine($r)) {
    $strategy = new \RealmForge\Rulesets\Baronies\BaronyStrategy($r);
    check('computer strategy: the config names the class, and it is a strategy',
        [$cfg['computer']['strategy'], $strategy instanceof \RealmForge\Core\ComputerStrategy], ['BaronyStrategy', true]);
    $baron = static fn (array $empire): array => ['empire' => $empire + ['status' => \RealmForge\Engine\Empire::ACTIVE, 'empire_id' => 1, 'turns' => 8,
        'resources' => ['gold' => 200000, 'food' => 100000, 'tech' => 0, 'deposits' => 0], 'meters' => ['support' => 100, 'morale' => 100],
        'unrest' => 'loyal', 'land' => ['coast' => 0, 'waste' => 0], 'units' => [], 'population' => 10000, 'score' => 5000, 'protected_turns' => 0],
        'raiders' => ['camps' => ['camp1']], 'modifiers' => ['totals' => []]];
    // every move over the personalities, difficulties and 15 seeds, at the options given (see computerSweep)
    $sweep = static fn (array $view, array $opts = []): array => computerSweep($strategy, $view, computerRivals([3002, 3003, 3004], land: 100), $opts + [
        'wire' => ['turns' => ['action', 'times'], 'act' => ['action', 'target', 'item', 'amount'], 'cast' => [], 'attack' => [], 'raid' => [],
            'scout' => [], 'declare_war' => [], 'train' => [], 'build' => [], 'buy_land' => []]]);
    $acts = static fn (array $runs, string $action): array => array_values(array_filter(computerMoves($runs, 'act'),
        static fn (array $m): bool => $m[1]['action'] === $action));
    $amounts = static fn (array $moves): array => array_values(array_unique(array_map(static fn (array $m): int => (int)$m[1]['amount'], $moves)));
    $items = $r->rulesetActions()['clear_waste']['items'];

    // waste: cleared into a kind of region the game offers, as many acres as the baron has and a share of its gold pays for
    $waste = $acts($sweep($baron(['land' => ['coast' => 0, 'waste' => 20]])), 'clear_waste');
    check('a baron with 20 regions of waste and gold clears them into a kind of region the game offers',
        [$amounts($waste), array_values(array_diff(array_unique(array_map(static fn (array $m): string => $m[1]['item'], $waste)), $items))], [[20], []]);
    check('...and with no waste, or 400 gold, clears none',
        [count($acts($sweep($baron([])), 'clear_waste')), count($acts($sweep($baron(['land' => ['waste' => 20], 'resources' => ['gold' => 400, 'food' => 100000]])), 'clear_waste'))],
        [0, 0]);
    // the feast: to loyal (90), when the people are not
    $riot = $sweep($baron(['meters' => ['support' => 40, 'morale' => 100], 'unrest' => 'rioting']));
    check('a baron whose people are rioting (support 40) holds a feast for 5 lots of 10 points', $amounts($acts($riot, 'feast')), [5]);
    $coastal = $sweep($baron(['meters' => ['support' => 70, 'morale' => 100], 'unrest' => 'uneasy', 'land' => ['coast' => 10, 'waste' => 0]]));
    check('...a baron with salt coasts and uneasy people holds one for 2 lots, and one with no coast does not',
        [$amounts($acts($coastal, 'feast')), count($acts($sweep($baron(['meters' => ['support' => 70, 'morale' => 100], 'unrest' => 'uneasy'])), 'feast'))], [[2], 0]);
    check('...and loyal people get no feast', count($acts($sweep($baron([])), 'feast')), 0);
    // the bounty: when the troops have lost heart and there are troops
    $low = $sweep($baron(['meters' => ['support' => 100, 'morale' => 30], 'units' => ['infantry' => 100]]));
    check('a baron with 100 infantry and morale 30 pays a bounty of 6 lots of 10 points', $amounts($acts($low, 'bounty')), [6]);
    check('...none with no troops, and none when the morale is high', [count($acts($sweep($baron(['meters' => ['support' => 100, 'morale' => 30]])), 'bounty')),
        count($acts($sweep($baron(['units' => ['infantry' => 100]])), 'bounty'))], [0, 0]);
    check('...and none with too little gold: a session spends a share of it',
        count($acts($sweep($baron(['meters' => ['support' => 20, 'morale' => 20], 'units' => ['infantry' => 100], 'resources' => ['gold' => 8000, 'food' => 100000]])), 'bounty')), 0);
    // wars: every attack comes after a war on its target (the engine's strategy declares it, and the baron adds no declaration)
    $army = $baron(['units' => ['infantry' => 500, 'jet' => 200, 'tank' => 50, 'spy' => 5], 'resources' => ['gold' => 5000000, 'food' => 100000, 'tech' => 0, 'deposits' => 0]]);
    computerWarChecks($strategy, $army, ['turns' => ['action', 'times'], 'attack' => [], 'declare_war' => [], 'train' => [], 'build' => []], 'a raider');
    // missiles: a strike is only launched with a missile in store; without one the baron sends an assault on the same target
    $missileTypes = array_keys(array_filter($r->attackTypes(), static fn (array $d): bool => ($d['consumes'] ?? []) !== []));
    $attacks = computerMoves($sweep($army, ['personalities' => ['raider', 'builder']]), 'attack');
    check('a baron with troops and no missiles attacks, and launches no missile strike', [count($attacks) > 0,
        count(array_filter($attacks, static fn (array $m): bool => in_array($m[1]['type'], $missileTypes, true)))], [true, 0]);
    $stocked = $baron(['units' => $army['empire']['units'] + ['cinder_missile' => 3, 'venom_missile' => 3, 'blight_missile' => 3],
        'resources' => $army['empire']['resources']]);
    check('...and one with missiles in store may launch them',
        count(array_filter(computerMoves($sweep($stocked, ['personalities' => ['raider', 'builder']]), 'attack'),
            static fn (array $m): bool => in_array($m[1]['type'], $missileTypes, true))) > 0, true);
    // the score range: the rivals here score about 3,000, under 30% of a baron of 20,000, so no battle for land goes at them
    $landTypes = array_keys(array_filter($r->attackTypes(), static fn (array $d): bool => ($d['takes'] ?? null) === 'land'));
    $giant = $baron(['score' => 20000, 'units' => $army['empire']['units'], 'resources' => $army['empire']['resources']]);
    check('a baron sends no battle for land at rivals beneath the score range, and does at rivals within it', [
        count(array_filter(computerMoves($sweep($giant, ['personalities' => ['raider', 'builder']]), 'attack'),
            static fn (array $m): bool => in_array($m[1]['type'], $landTypes, true))),
        count(array_filter($attacks, static fn (array $m): bool => in_array($m[1]['type'], $landTypes, true))) > 0], [0, true]);
    // the spies: ops are cast with them, never without
    $casts = computerMoves($sweep($army, ['personalities' => ['builder', 'raider']]), 'cast');
    check('a baron with spies casts ops, only ones the game has, with a rival for the ones that need one', [count($casts) > 0,
        array_values(array_filter($casts, static fn (array $m): bool => !isset($r->ops()[$m[1]['op']]) || (($r->ops()[$m[1]['op']]['target'] ?? 'enemy') === 'enemy') !== isset($m[1]['target'])))],
        [true, []]);
    $unarmed = $baron(['units' => ['infantry' => 500], 'resources' => ['gold' => 5000000, 'food' => 100000, 'tech' => 0, 'deposits' => 0]]);
    check('...and one with none casts none', computerCount($sweep($unarmed), 'cast'), 0);
    check('a baron with spies scouts the camp before it raids it', computerPreceded($sweep($army, ['personalities' => ['raider'],
        'difficulties' => ['normal', 'hard']]), 'raid', static fn (array $m): array => ['scout', ['op' => 'scout_camp', 'camp' => $m[1]['camp']]]), [true, true]);
}


// Group attacks (RealmForge 0.6, docs/RULESETS.md#group-attacks): the barons of a compact pool their troops in an assault, a
// strike or a siege; the guerrilla band, the hunt and the missiles stay a baron's own.
if (groupEngine()) {
    groupSettingChecks('baronies', $r, $dir, ['enabled' => true, 'types' => ['assault', 'strike', 'siege'], 'window_minutes' => 180, 'min_members' => 2,
        'max_members' => null, 'partners' => false, 'nations' => false, 'nation_target' => 'strongest', 'share' => 0.75, 'turns' => null,
        'launch_early' => true, 'cancel' => true], ['assault', 'strike', 'siege'], 'hunt', refused(...));
    $grouped = array_intersect_key($r->attackTypes(), array_flip(['assault', 'strike', 'siege']));
    check('group attacks: a compact holds 5, so a group is never larger, and joining costs no turns', [$r->diplomacy()['alliance_size'],
        $r->combat()['turns'], array_values(array_unique(array_column($grouped, 'turns')))], [5, 0, [0]]);
    // A pool by hand: A commits 300 infantry (1 each) and 20 tanks (4 each), B 100 jets (2) and 20 bombers (6), on a rival of 100
    // ridges and 50 deserts whose assault takes a fifth. Strength 380 and 320 of 700, three quarters of each share kept.
    $group = groupService($r);
    $pool = ['a' => ['infantry' => 300, 'tank' => 20], 'b' => ['jet' => 100, 'bomber' => 20]];
    check('group strength by committed attack', [$group->strength($pool['a']), $group->strength($pool['b'])], [380.0, 320.0]);
    check('the pool\'s losses follow what each committed', \RealmForge\Engine\GroupAttackService::spread(['infantry' => 31, 'bomber' => 3, 'tank' => 1], $pool),
        ['a' => ['infantry' => 31, 'tank' => 1], 'b' => ['bomber' => 3]]);
    $rival = $s->with(['land' => ['ridge' => 100, 'desert' => 50]]);
    $won = $r->battleOutcome('assault', ['won' => true], 0.2, $s->with(['land' => ['ridge' => 100]]), $rival);
    check('the spoils split by strength, at three quarters', [$won['gains'], groupSplit($won['gains'], ['a' => 380.0, 'b' => 320.0], 0.75)],
        [['ridge' => 20, 'desert' => 10], ['a' => ['ridge' => 8, 'desert' => 4], 'b' => ['ridge' => 6, 'desert' => 3]]]);
    // A group that finds a barony with no troops to hold it overruns it as one baron would, and the compact shares the lot
    $bare = $rival->with(['units' => ['spy' => 3]]);
    $won = $r->battleOutcome('assault', ['won' => true], 0.2, $s->with(['land' => ['ridge' => 100]]), $bare);
    check('an overrun by a group: every region goes to the pool, shared by strength', [$won['gains'], groupSplit($won['gains'], ['a' => 380.0, 'b' => 320.0], 0.75)],
        [['ridge' => 100, 'desert' => 50], ['a' => ['ridge' => 40, 'desert' => 20], 'b' => ['ridge' => 34, 'desert' => 17]]]);
    groupComputerChecks('baronies', $r, $strategy ?? new \RealmForge\Rulesets\Baronies\BaronyStrategy($r), ['infantry' => 500, 'jet' => 100, 'tank' => 20, 'turret' => 100,
        'spy' => 5], 'assault', 8, 0);
}

finish();
