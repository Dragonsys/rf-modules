<?php

declare(strict_types=1);

/**
 * Checks for the Ashen Baronies ruleset (rulesets/baronies) against a RealmForge checkout: the package loads, its
 * region bonuses and their caps, a few days worked out by hand, hunger and unpaid upkeep on the support ladder, and
 * that a bad region_bonuses section is refused.
 *
 *   php tests/baronies.php <path to realmforge> [<rulesets folder>, default rulesets]
 */
$engine = $argv[1] ?? exit("Usage: php tests/baronies.php <path to realmforge> [<rulesets folder>]\n");
$dir = $argv[2] ?? dirname(__DIR__) . '/rulesets';
require "$engine/src/autoload.php";
use RealmForge\Core\Rulesets;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Baronies\BaronyRuleset;
$fail = 0;
function check(string $what, mixed $got, mixed $want): void { global $fail;
  $ok = is_float($want) ? abs($got - $want) < 1e-9 : $got === $want;
  if (!$ok) $fail++;
  printf("%s %s: got %s, want %s\n", $ok ? 'ok  ' : 'FAIL', $what, json_encode($got), json_encode($want)); }
$r = EmpireFamily::ruleset('baronies', $dir);
$s = $r->newEmpire([]);
// Starting modifiers: labs 5 of 100 acres (+5% output), fortified 5 of 100 (+2 x 5% = +10% defence).
check('production.food at start', $r->modifier($s, 'production.food'), 1.05);
check('defence at start', $r->modifier($s, 'defence'), 1.1);
check('income has no region bonus', $r->modifier($s, 'income'), 1.0);
// Caps: labs 30 of 100 give the cap of a fifth (+20%); fortified 40 of 100 give the cap of a quarter (+50%).
$big = $s->with(['land' => ['farmland' => 30, 'labs' => 30, 'fortified' => 40]]);
check('labs cap', $r->modifier($big, 'production.gold'), 1.2);
check('fortified cap', $r->modifier($big, 'defence'), 1.5);
// One plain day, by hand:
//  produce: food 240 x 1.05 = 252; gold 200 x 1.05 = 210; infantry 1 x 1.05 = 1
//  tithes:  1200 x 1 x 20% = 240
//  upkeep:  labs 10 + fortified 5 + infantry 101 x 0.5 + spies 10 = 75.5 -> 76; gold 5000 + 210 + 240 - 76 = 5374
//  feed:    1200 x 0.1 + 101 x 0.25 + 10 x 0.25 = 147.75 -> 148; food 2000 + 252 - 148 = 2104
//  grow:    1200 x 3% = 36 -> 1236 (room for 1575); spoil: 2104 x 1% = 21 -> 2083
$t = $r->tick($s, new TickContext())->state;
check('plain day gold', $t->resources['gold'], 5374);
check('plain day food', $t->resources['food'], 2083);
check('plain day infantry', $t->units['infantry'], 101);
check('plain day people', $t->population, 1236);
check('plain day support', $t->unrest, 'loyal');
// Work the fields: food 240 x 1.05 x 1.5 = 378; 2000 + 378 - 148 = 2230; spoil 22 -> 2208
$t = $r->tick($s, new TickContext('harvest'))->state;
check('harvest food', $t->resources['food'], 2208);
// Drill recruits: infantry 1 x 1.05 x 3 = 3.15 -> 3; upkeep 103 x 0.5 + 25 = 76.5 -> 77; gold 5373
$t = $r->tick($s, new TickContext('drill'))->state;
check('drill infantry', $t->units['infantry'], 103);
check('drill gold', $t->resources['gold'], 5373);
// Levy: tithes 240 x 1.5 = 360; gold 5000 + 210 + 360 - 76 = 5494
$t = $r->tick($s, new TickContext('levy'))->state;
check('levy gold', $t->resources['gold'], 5494);
// Reclaim: 2 acres of farmland (produce runs after, so 32 acres x 8 = 256 x 1.05 = 268.8 -> 269 food)
$t = $r->tick($s, new TickContext('reclaim'))->state;
check('reclaim farmland', $t->land['farmland'], 32);
// Hunger: no rations at all -> 252 made, 148 needed, so give it none and many mouths
$hungry = $s->with(['resources' => ['gold' => 0, 'food' => 0], 'population' => 5000]);
$t = $r->tick($hungry, new TickContext())->state;
// need 5000 x 0.1 + 27.75 = 527.75 -> 528; have 252 -> short 276; lost 5000 x 10% x 276/528 = 261.4 -> 261
// gold: 0 + 210 + 1000 tithes = 1210 >= 76, paid; so only hunger: loyal -> uneasy
check('famine people', $t->population, 5000 - 261 - (int)round((5000 - 261 - 1575) * 0.2));
check('famine support', $t->unrest, 'uneasy');
// Unpaid upkeep and hunger together: two steps down
$broke = $hungry->with(['taxRate' => 0, 'land' => ['farmland' => 0, 'mines' => 0, 'towns' => 30, 'barracks' => 10, 'labs' => 5, 'fortified' => 5]]);
check('broke and hungry support', $r->tick($broke, new TickContext())->state->unrest, 'restive');
// A ten-day run with no actions stays fed and paid
$t = $s; for ($i = 0; $i < 10; $i++) { $t = $r->tick($t, new TickContext())->state; }
echo "after 10 days: ", json_encode(['gold' => $t->resources['gold'], 'food' => $t->resources['food'], 'pop' => $t->population, 'inf' => $t->units['infantry'], 'unrest' => $t->unrest, 'score' => $r->score($t)]), "\n";
check('10 days support', $t->unrest, 'loyal');
// A bad region_bonuses section is refused
$c = Rulesets::load('baronies', $dir);
$c['region_bonuses']['ruins'] = ['modifiers' => ['luck' => 1], 'max_share' => 2];
try { new BaronyRuleset($c); check('bad bonuses refused', false, true); }
catch (InvalidRulesetException $e) { check('bad bonuses refused', $e->problems, ['region_bonuses.ruins is not a known land type']); }
$c = Rulesets::load('baronies', $dir);
$c['region_bonuses']['labs'] = ['modifiers' => ['luck' => 1], 'max_share' => 2];
try { new BaronyRuleset($c); check('bad bonus fields refused', false, true); }
catch (InvalidRulesetException $e) { check('bad bonus fields refused', $e->problems, ['region_bonuses.labs.max_share must be a number above 0, at most 1', 'region_bonuses.labs.modifiers.luck is not a known modifier']); }
[$ok, $why] = Rulesets::offered(false, [], $dir);
check('offered with verify off', array_keys($ok), ['baronies']);
echo $fail ? "$fail FAILED\n" : "all passed\n";
exit($fail ? 1 : 0);
