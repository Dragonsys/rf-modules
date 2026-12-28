<?php

declare(strict_types=1);

/**
 * Checks for the Shires of Arcady ruleset (rulesets/empire/shires) against a RealmForge checkout: the package loads, the first
 * days worked out by hand (matching the original's first three days), work days, income per head, tax and growth,
 * morale and the income per head as meters, learning as stores and the days of study that fill them, the days that building,
 * training, trade deals and pacts take, protection that stops trade, building on free acres and tearing buildings down,
 * keeps (bowmen and trebuchets most), the attacks' damage, how far a mission reaches and a revolt with drafted folk, the
 * scholars', fair-day and stand-aside pacts, worth and worth for each acre in the rankings, a day left unplayed, and that bad
 * sections of the shire's own are refused, and group attacks and nations (the settings, a pool's shares worked by hand, and
 * computer lords joining and voting).
 *
 *   php tests/empire/shires.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/shires.php';
require dirname(__DIR__) . '/lib/check.php';
require dirname(__DIR__) . '/lib/computer.php';
require dirname(__DIR__) . '/lib/dice.php';
require dirname(__DIR__) . '/lib/group.php';
use RealmForge\Core\GameError;
use RealmForge\Core\Lang;
use RealmForge\Core\Rulesets;
use RealmForge\Core\View;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Engine\Treaties;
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
// The original showed 120 acres, 1,235 silver, 410 bushels, about 109 folk and 5.08 a head (it rounds food down). It charges
// nothing to keep troops; here the 20 militia draw 0.4 silver each a day (balance), 8 a day, so the silver below is the original's
// less 8, 16 and 24.
$t = $r->tick($s, new TickContext('explore'))->state;
check('day 1', [$t->totalLand(), $t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [110, 1067, 45, 103, 5.03]);
$t = $r->tick($t, new TickContext('explore'))->state;
check('day 2', [$t->totalLand(), $t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [120, 1137, 39, 106, 5.0578]);
$report = $r->tick($t, new TickContext('harvest'));
$t = $report->state;
check('day 3 harvest', $report->params('produced'), ['target' => 'grain', 'amount' => 375]);
check('day 3', [$t->resources['silver'], $t->resources['grain'], $t->population, $r->incomePerHead($t)],
    [1210, 408, 109, 5.0835]);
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

// Morale is a meter: a point back a day, 6 on a rally day (5 more, and the day's 1), never past 100; it scales attack and defence
$low = $s->with(['meters' => ['morale' => 80.0] + $s->meters]);
check('morale comes back', [$r->morale($r->tick($low, new TickContext('dig'))->state),
    $r->morale($r->tick($low, new TickContext('rally'))->state), $r->morale($r->tick($s, new TickContext('rally'))->state)],
    [81, 86, 100]);
check('morale in battle', [$r->modifier($low, 'attack'), $r->modifier($low, 'defence')], [0.8, 0.8]);

// The status page holds the shire's figures as meters (morale, income per head) and stores (the five kinds of learning)
check('status page: the meters and the stores', [array_keys($r->meters()), $s->meters, array_slice(array_keys($r->resources()), 2), $s->resources],
    [['morale', 'income'], ['morale' => 100.0, 'income' => 5.0], ['husbandry', 'mining', 'building', 'commerce', 'armoury'],
        ['silver' => 1000, 'grain' => 50, 'husbandry' => 0, 'mining' => 0, 'building' => 0, 'commerce' => 0, 'armoury' => 0]]);
check('learning is kept off the markets and out of deals', array_map(static fn(string $k): mixed => $r->resources()[$k]['trade'] ?? true,
    ['silver', 'husbandry', 'mining', 'building', 'commerce', 'armoury']), [true, false, false, false, false, false]);

// Learning: a day of study is 5 points of one kind, a fifth of a percent each, so 1% a day, up to 50% (250 points). Study is the shire's
// own action, a day long, tagged `learning`.
$ctx = new ActionContext(1_000_000, new Dice([]));
check('a day of study', array_map(static fn(string $k): array => [$r->rulesetActions()[$k]['turns'], $r->rulesetActions()[$k]['kind'],
    $r->rulesetActions()[$k]['gives']], ['study_fields', 'study_arms']),
    [[[1, 1], 'learning', ['husbandry' => 5]], [[1, 1], 'learning', ['armoury' => 5]]]);
$studied = $r->perform('study_fields', $s, null, [], $ctx)->self;
check('studied: five points of husbandry, worth 1%', [$studied->resources['husbandry'], $r->learning($studied, 'husbandry')], [5, 0.01]);
check('husbandry lifts the harvest', $r->modifier($studied, 'production.grain', 'harvest'), 1.01);
$armed = $s->with(['resources' => ['armoury' => 300, 'building' => 50] + $s->resources]);
check('armoury and building (the armoury stops at 50%)', [$r->modifier($armed, 'unit_cost'), $r->capacity($armed)], [0.5, 193]);
// at 249 points one more day is allowed and tops it up; at the top (250 points, 50%) it is refused before it costs a day
$nearly = $s->with(['resources' => ['mining' => 249] + $s->resources]);
$top = $r->perform('study_mines', $nearly, null, [], $ctx)->self;
check('study at 249 points tops it up', [$top->resources['mining'], $r->learning($top, 'mining'), $r->learningFull($top, 'mining'), $r->learningFull($nearly, 'mining')],
    [254, 0.5, true, false]);
try {
    $r->perform('study_mines', $top, null, [], $ctx);
    $refused = 'accepted';
} catch (GameError $e) {
    $refused = [$e->key, $e->params];
}
check('study at the top is refused', $refused, ['learning_full', ['area' => 'mining']]);
// The scholars' pact: each side gets a fifth of what the other studies, which is a whole point of the five a day brings
$scholars = $r->treaties()['scholars'];
check('scholars\' pact', [$scholars['limit'], $scholars['shares'], Treaties::share($scholars, 'proposer', 'learning'),
    Treaties::share($scholars, 'acceptor', 'learning'), (int)floor(5 * Treaties::share($scholars, 'acceptor', 'learning'))],
    [2, ['learning' => 0.2], 0.2, 0.2, 1]);

// Buildings need a free acre; tearing one down (the engine's own action, which gives nothing back here) frees it
check('room to build', $r->cannotBuild($s, 'keep'), null);
$full = $s->with(['buildings' => ['cottage' => 75] + $s->buildings]);
check('no room', $r->cannotBuild($full, 'keep'), 'room');
check('tearing a building down frees its acre', [$r->freeAcres($full), $r->freeAcres($full->with(['buildings' => ['cottage' => 74] + $full->buildings])),
    $r->cannotBuild($full->with(['buildings' => ['cottage' => 74] + $full->buildings]), 'keep')], [0, 1, null]);
check('the engine can demolish, and gives nothing back', [method_exists(\RealmForge\Engine\EmpireService::class, 'demolish'),
    $r->construction()['refund'], $r->buildings()['cottage']['refund'] ?? null], [true, 0.0, null]);

// Building, training, each trade deal and each pact offered or answered take a day, and a new shire may not trade either
check('management: a day each', $r->management(), ['build' => 1, 'train' => 1, 'trade' => 1, 'treaty' => 1]);
check('protection keeps a new shire out of trade as well as war', $r->protection(), ['blocks' => ['attack', 'ops', 'trade', 'market']]);

// Keeps: defence rises 5 x their share of the acres, up to half again; they don't help against the special attacks
$walled = $s->with(['buildings' => ['keep' => 10] + $s->buildings]);
check('keeps', [$r->fortFactor($walled), $r->fortFactor($s->with(['buildings' => ['keep' => 30] + $s->buildings])),
    $r->modifier($walled, 'defence')], [1.5, 1.5, 1.5]);
check('keeps against assault and raid', [$r->attackPower('assault', 100.0, $s, $walled), $r->attackPower('raid', 100.0, $s, $walled)],
    [100.0, 150.0]);
// Bowmen and trebuchets gain half as much again from the keeps: 10 keeps in 100 acres lift the rest 1.5 times, those two 1.75
// (1.5 and 1.1667 as modifiers, which multiply); 5 keeps lift the rest 1.25 and those two 1.375 (1.25 and 1.1)
$small = $s->with(['buildings' => ['keep' => 5] + $s->buildings]);
check('keeps: the lift of each troop, bowmen and trebuchets most', [$r->modifier($walled, 'defence.militia'), $r->modifier($walled, 'defence.bowman') * 1.5,
    $r->modifier($walled, 'defence.trebuchet') * 1.5, $r->modifier($walled, 'defence.lancer'), $r->fortExtra($small), $r->modifier($small, 'defence.bowman') * 1.25],
    [1.0, 1.75, 1.75, 1.0, 1.1, 1.375]);
// Against a raid the keeps count for nothing, so the extra comes back out of the defence in proportion to what bowmen and
// trebuchets make of it: 10 bowmen (60) with 10 militia (20) are three quarters of the strength, so 107.5 becomes 100; all
// bowmen 110 becomes 100; no bowmen, or an assault, leaves it alone
check('keeps: against a raid the extra comes back out', array_map(static fn(float $p): float => round($p, 6), [
    $r->defencePower('raid', 107.5, $s, $small, ['attackers' => ['lancer' => 5], 'defenders' => ['bowman' => 10, 'militia' => 10]]),
    $r->defencePower('raid', 110.0, $s, $small, ['attackers' => ['lancer' => 5], 'defenders' => ['bowman' => 10]]),
    $r->defencePower('raid', 80.0, $s, $small, ['attackers' => ['lancer' => 5], 'defenders' => ['militia' => 10, 'lancer' => 20]]),
    $r->defencePower('assault', 107.5, $s, $small, ['attackers' => ['lancer' => 5], 'defenders' => ['bowman' => 10, 'militia' => 10]])]),
    [100.0, 100.0, 80.0, 107.5]);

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

// Wages (balance; the original keeps troops free): every troop draws a seventy-fifth of its price in silver a day, and the
// day's wages come out of the day's taxes. 1,000 militia at 0.4 are 400 silver; a shire with no silver and no tax to pay them is
// left with the wage unpaid, and so hungry.
check('wages: a seventy-fifth of the price, in silver',
    array_map(static fn(string $k): array => $r->units()[$k]['upkeep'], array_keys($r->units())),
    [['silver' => 0.4], ['silver' => 0.8], ['silver' => 0.8], ['silver' => 1.33], ['silver' => 0.33]]);
$army = $s->with(['units' => ['militia' => 1000, 'trebuchet' => 30], 'resources' => ['silver' => 5000] + $s->resources]);
$noTax = fn(EmpireState $e): EmpireState => $e->with(['taxRate' => 0]);
check('wages: silver paid out of the day, 1,000 militia at 0.4 and 30 trebuchets at 1.33',
    $noTax($army)->resources['silver'] - $r->tick($noTax($army), new TickContext('explore'))->state->resources['silver'], 440);
check('wages: a shire with no taxes to cover them goes hungry',
    [$r->tick($noTax($army)->with(['resources' => ['silver' => 100] + $army->resources]), new TickContext('explore'))->state->resources['silver'],
        $r->tick($noTax($army)->with(['resources' => ['silver' => 100] + $army->resources]), new TickContext('explore'))->state->unrest], [0, 'hungry']);
$town = $army->with(['population' => 10000]);
check('wages: a day of taxes covers a big army\'s wages', $r->tick($town, new TickContext('explore'))->state->resources['silver'] > 5000, true);

// The grain market: the only good on it, and a real spread. A full market sells a bushel at 3 silver and pays 1.5; an empty one asks 6 and
// pays 3. Buying 1,000 bushels at 60,000 of 300,000 in stock is priced at the middle of the purchase (59,500).
$market = $r->worldMarket();
check('market: grain only, silver and the kinds of learning are not on it', [array_keys($market), $market['grain']['price'],
    $market['grain']['sell_share'], $market['grain']['scarcity'], $market['grain']['stock'], $market['grain']['max_stock'],
    $market['grain']['refill_per_day']], [['grain'], 3.0, 0.5, 1.0, 60000, 300000, 25000]);
$mm = (new \ReflectionClass(\RealmForge\Engine\MarketService::class))->newInstanceWithoutConstructor();
$g = $market['grain'];
check('market: a thousand bushels cost about 3,000 silver and pay about 1,500 at a full market, and about 6,000 and 3,000 at an empty one',
    [$mm->buyCost($g, 300000, 0, 1000), $mm->sellPay($g, 299000, 1000), $mm->buyCost($g, 1000, 0, 1000), $mm->sellPay($g, 0, 1000)],
    [3005, 1502, 5995, 2997]);
check('market: 1,000 bushels bought at the opening stock, then sold back at once, lose half the silver',
    [$mm->buyCost($g, 60000, 0, 1000), $mm->sellPay($g, 59000, 1000)], [5405, 2702]);
check('market: whatever the stock, buying a lot and selling it straight back returns half the silver',
    array_map(static fn(int $stock): bool => $mm->sellPay($g, $stock - 1000, 1000) * 2 <= $mm->buyCost($g, $stock, 0, 1000)
        && $mm->sellPay($g, $stock - 1000, 1000) * 2 >= $mm->buyCost($g, $stock, 0, 1000) - 2, [1000, 50000, 100000, 200000, 300000]),
    [true, true, true, true, true]);
check('market: a new shire stays out of it while protected', in_array('market', $r->protection()['blocks'], true), true);
check('market: grain may be traded, learning may not', [\RealmForge\Engine\MarketService::tradable($r, 'grain'),
    \RealmForge\Engine\MarketService::tradable($r, 'husbandry')], [true, false]);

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

// engines before 0.7 also ask whether the files match a tested version ($verify, $tested); from 0.7 only the folder counts
$offeredArgs = (new ReflectionMethod(Rulesets::class, 'offered'))->getNumberOfParameters() > 1 ? [false, [], $dir] : [$dir];
[$ok, $why] = Rulesets::offered(...$offeredArgs);
check('offered to a server', in_array('shires', array_keys($ok), true), true);
// Bonuses in force: the shire's standing rules are listed (not its workdays), and every modifier's parts multiply
// to its total. A 25% tax, 80% morale, 5 keeps, and learning in building and the armoury.
$bonus = sourcesAddUp($r, $s->with(['taxRate' => 25, 'buildings' => ['keep' => 5] + $s->buildings,
    'meters' => ['morale' => 80.0] + $s->meters, 'resources' => ['building' => 10, 'armoury' => 5] + $s->resources]));
if ($bonus !== null) {
    check('bonuses: own rules listed', $bonus[0], ['forts', 'learning:armoury', 'learning:building', 'morale', 'tax']);
    check('bonuses: parts add up', $bonus[1], []);
}

// Missions land harder the more your informers outnumber theirs: as many times over as the ratio of informers per acre, from once to
// 3 times, the engine applying the first. Their militia after the engine's own 5% (200 down to 190), by hand:
//  twice as many informers: a further 1 - 0.95 = 5% of 190 is 9.5, so 9 more go (181); a shire with none, 3 times: 1 - 0.95 ** 2 = 9.75%
//  of 190 is 18.5, so 18 go (172); level or below, or a failure, or a scouting: nothing more.
$mine = $s;
$them = $s->with(['units' => ['militia' => 190, 'informer' => 5], 'population' => 1000, 'buildings' => ['cottage' => 100, 'field' => 10],
    'resources' => ['grain' => 700, 'silver' => 50]]);
$landed = static fn(string $op, bool $ok, float $ratio): array => $r->opOutcome($op, $ok, $ratio, $mine, $them);
check('missions: twice the informers', $landed('desert', true, 2.0)['target']->units['militia'], 181);
check('missions: no informers against you, the cap of 3 times', $landed('desert', true, INF)['target']->units['militia'], 172);
check('missions: level, outnumbered, failed or scouting', [$landed('desert', true, 1.0)['target']->units['militia'], $landed('desert', true, 0.5)['target']->units['militia'],
    $landed('desert', false, 3.0)['target']->units['militia'], $landed('scout', true, 3.0)['target']->units['militia']], [190, 190, 190, 190]);
check('missions: the caster is told how hard it landed', $landed('desert', true, 2.0)['notices'], [['side' => 'caster', 'event' => 'mission_weight',
    'params' => ['op' => 'desert', 'times' => 2.0]]]);
check('missions: more of the grain (30% a second time on 700 is 210), cottages (5% of 100 is 5) and informers (10% of 5 is 0)', [
    $landed('granary', true, 2.0)['target']->resources['grain'], $landed('torch', true, 2.0)['target']->buildings, $landed('hunt', true, 2.0)['target']->units['informer']],
    [490, ['cottage' => 95, 'field' => 10], 5]);
check('missions: dismay and leaving grow as the value to the power of the extra times', [$landed('dishearten', true, 2.0)['effects'], $landed('unsettle', true, 3.0)['effects']],
    [[['side' => 'target', 'modifier' => 'attack', 'value' => 0.85, 'minutes' => 1440], ['side' => 'target', 'modifier' => 'defence', 'value' => 0.85, 'minutes' => 1440]],
        [['side' => 'target', 'modifier' => 'growth', 'value' => 0.0625, 'minutes' => 1440], ['side' => 'target', 'modifier' => 'income', 'value' => 0.81, 'minutes' => 1440]]]);
// Inciting a revolt drafts 20 of your own folk (lost whether it works or not) and kills a twentieth of theirs: 5% of 1000 is 50 by the
// engine, and with twice the informers a second blow of the same 5% (the state here is after the engine's): 1000 down to 950
check('incite: drafts 20 of your own folk, and kills 5% of theirs', [$r->ops()['incite']['cost'], $r->ops()['incite']['destroys'], $r->ops()['incite']['share'],
    $landed('incite', true, 2.0)['target']->population], [['population' => 20], 'population', 0.05, 950]);

// The fair-day pact is worth more with a bigger partner: its 5% rises by 0.05 for each whole measure of your land the partner has beyond it,
// up to 0.05 more. A partner of 200 acres against your 100 earns the most, one of 150 half of it, and an equal or smaller one earns the pact's own
$partner = static fn(int $mine, int $theirs, string $type = 'fairs'): array => $r->treatyModifiers($type, 'proposer',
    ['land' => $mine, 'score' => 1, 'networth' => 1], ['land' => $theirs, 'score' => 1, 'networth' => 1], 5);
check('fair-day pact: a bigger partner', [$partner(100, 200), $partner(100, 150), $partner(100, 400), $partner(100, 100), $partner(100, 60), $partner(0, 60),
    $partner(100, 200, 'truce')], [['income' => 1.05], ['income' => 1.025], ['income' => 1.05], [], [], [], []]);
check('fair-day pact: its own 5% stays', $r->treaties()['fairs']['modifiers'], ['income' => 1.05]);
// Standing aside overrides a shield pact: a shield ally who has stood aside with the attacker lends nothing against it
check('pacts: the shield and standing aside', [$r->treaties()['shield']['defend'], $r->treaties()['aside']['blocks_defend'], $r->treaties()['shield']['blocks_defend'] ?? false,
    $r->treaties()['aside']['limit']], [0.2, true, false, 3]);

// Worth, land and worth for each acre are ranked beside the score. The score is the worth, and there is no separate net worth:
// land 100 x 10, folk 100, 35 cottages x 1.5 + 15 fields x 5 + 5 mines x 10 + 5 markets x 10 = 227.5, 20 militia x 0.3 and 1,000 silver x
// 0.001 make 1,334.5, which rounds to 1,335
check('the score is the worth, and no net worth repeats it', [$r->score($s), $r->networth($s)], [1335, 0]);
$bare = $s->with(['buildings' => [], 'units' => []]);
check('worth for each acre, to a decimal: 1,101 over 100 acres, 3,101 over 300', [$r->rankingColumns($bare), $r->rankingColumns($bare->with(['land' => ['acres' => 300]]))],
    [['worth_per_acre' => 11.0], ['worth_per_acre' => 10.3]]);
check('worth for each acre with no land at all', $r->rankingColumns(new EmpireState()), ['worth_per_acre' => 0.0]);

// The new wording, in the shire's voice and with every placeholder filled
$tmp = sys_get_temp_dir() . '/rf-shires-' . getmypid();
@mkdir("$tmp/engine", 0777, true);
@mkdir("$tmp/shires", 0777, true);
copy("$engine/lang/engine/en.php", "$tmp/engine/en.php");
copy("$dir/shires/lang/en.php", "$tmp/shires/en.php");
$words = new Lang('shires', 'en', $tmp);
check('wording: the study, the shared learning, a mission that lands harder, a full store and the meter', [
    $words->t('news.acted', ['action' => 'study_fields']), $words->t('news.treaty_share', ['empire' => 'Applewick', 'kind' => 'learning', 'gains' => ['husbandry' => 1]]),
    $words->t('news.mission_weight', ['op' => 'desert', 'times' => 2.0]), $words->t('error.learning_full', ['area' => 'mining']),
    $words->t('event.meter', ['meter' => 'morale', 'change' => 1, 'value' => 99])],
    ['The day went to your studies: Study husbandry.', 'Through your pact with Applewick, a share of their learning came to you: 1 Husbandry.',
        'Your informers outnumbered theirs, and the Coax the militia away landed 2 times as hard.',
        'Your scholars have nothing more to learn in mining. Spend the day on another kind of learning.',
        'The Morale of your folk changed by 1, to 99.']);
$view = new View(['lang' => $words, 'csrf' => new \RealmForge\Core\Csrf(new \RealmForge\Core\Session()), 'rules' => $r], "$dir/shires/views");
$heads = rankingHeadings($r, $view, ['worth_per_acre' => 11.0]);
if ($heads !== null) {
    check('the shire roll: land, folk, worth an acre and the worth, with no net worth column', $heads, ['#', 'Shire', 'Land', 'Population', 'Worth an acre', 'Worth']);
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
// Every land, building, troop, mission, attack and store has its picture, and the files keep to the engine's limits
if (class_exists(\RealmForge\Core\Images::class) && method_exists($r, 'images')) {
    $img = $r->images();
    check('the pictures are all there, within the limits', \RealmForge\Core\Images::warnings('shires', $img, $dir), []);
    check('the logo, banner and favicon', [$img['logo'], $img['banner'], $img['favicon']], ['logo.webp', 'banner.webp', 'favicon.png']);
    check('a picture for every key', [array_keys($img['buildings']), array_keys($img['units']), array_keys($img['ops']),
        array_keys($img['attack_types']), array_keys($img['resources']), array_keys($img['land_types'])],
        [array_keys($r->buildings()), array_keys($r->units()), array_keys($r->ops()), array_keys($r->attackTypes()),
            array_keys($r->resources()), array_keys($r->landTypes())]);
}

// What the test round with computer lords changed (README, State): an assault takes a twentieth of the land, a shire can be hit
// twice in a day and a second blow from the same attacker that day takes half as much; the computer lords build cottages and
// fields first and read the grain stock to know when a harvest is due.
check('attacks: an assault takes a twentieth of the land, the special ones a tenth of some buildings', array_map(
    static fn(array $t): float => $t['share'], $r->attackTypes()), ['assault' => 0.05, 'raid' => 0.1, 'harry' => 0.1, 'burn' => 0.1, 'bombard' => 0.1]);
check('combat: two hits a day on a shire, a repeat from the same attacker at half', [$r->combat()['max_hits'], $r->combat()['repeat_gain']], [2, 0.5]);
check('computer lords: build order and the grain line they harvest at', [$r->feature('autoplay'), Rulesets::load('shires', $dir)['computer']['build_order']],
    [[['action' => 'harvest', 'below' => ['grain' => 2000]], ['action' => 'dig']], ['cottage', 'field', 'mine', 'market', 'keep']]);

// Computer lords (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and
// where the engine has the strategy, a lord spends its days on the harvest the hints value most.
$cfg = Rulesets::load('shires', $dir);
computerNameChecks($cfg);
if (computerEngine($r)) {
    // With the grain under the autoplay line the harvest scores most; with it in hand a lord scouts for land instead, so that
    // grain does not pile up (the harvest weight was 9 and beat everything) and a shire that has lost land can win it back.
    check('computer lords harvest when the grain is low', computerFavourite($r, 20, ['silver' => 6000, 'grain' => 250]), 'harvest');
    check('...and scout for land when it is not', computerFavourite($r, 20, ['silver' => 6000, 'grain' => 9000]), 'explore');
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

    // The grain market: a lord whose grain has run low buys it, one with a great surplus sells, one with a fair stock does neither,
    // and they only ever trade grain
    $mart = ['grain' => ['stock' => 100000, 'max_stock' => 400000, 'buy' => 3, 'sell' => 1]];
    $trader = static function (int $grain, int $silver) use ($lord, $mart, $wire, $strategy, $army): array {
        $view = $lord($army);
        $view['empire']['resources'] = ['silver' => $silver, 'grain' => $grain];
        $view['empire']['population'] = 10000;
        $view['market'] = $mart;
        $view['afford'] = ['goods' => ['grain' => ['max' => (int)floor($silver / 3)]]];
        return computerSweep($strategy, $view, computerRivals([3002, 3003], land: 100),
            ['wire' => $wire + ['market_buy' => ['resource', 'amount'], 'market_sell' => ['resource', 'amount']]]);
    };
    $short = $trader(500, 200000);
    $rich = $trader(900000, 200000);
    $even = $trader(20000, 200000);
    check('market: a lord short of grain buys some, with its silver', [computerCount($short, 'market_buy') > 0, computerCount($short, 'market_sell')], [true, 0]);
    check('market: a lord with far more grain than it needs sells some, and buys none', [computerCount($rich, 'market_sell') > 0, computerCount($rich, 'market_buy')], [true, 0]);
    check('market: a lord with a fair stock trades none', [computerCount($even, 'market_buy'), computerCount($even, 'market_sell')], [0, 0]);
    check('market: only grain is traded, and never more than the lord can pay for',
        [array_values(array_unique(array_map(static fn(array $m): string => $m[1]['resource'],
            [...computerMoves($short, 'market_buy'), ...computerMoves($rich, 'market_sell')]))),
        count(array_filter(computerMoves($short, 'market_buy'), static fn(array $m): bool => $m[1]['amount'] * 3 > 200000))], [['grain'], 0]);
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
