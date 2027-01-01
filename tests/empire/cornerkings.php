<?php

declare(strict_types=1);

/**
 * Checks for the Corner Kings ruleset (rulesets/empire/cornerkings) against a RealmForge checkout: the package loads, the
 * manifest, the daily clock of minutes, the stand and style prices, buying health permits, hiring a cook (the chance,
 * the four hires a day and the twenty-cook limit), letting one go, a night's takings worked out by hand, every rival
 * action's outcomes with known dice, the inspector against health permits, buying the diner and ending the round,
 * going broke, the score, the vendor's two pages rendered, its wording, and that bad values in its own `corner` section
 * are refused.
 *
 *   php tests/empire/cornerkings.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/cornerkings.php";
require dirname(__DIR__) . "/lib/check.php";
require dirname(__DIR__) . "/lib/dice.php";
require dirname(__DIR__) . "/lib/computer.php";
use RealmForge\Core\Csrf;
use RealmForge\Core\GameError;
use RealmForge\Core\Lang;
use RealmForge\Core\Rulesets;
use RealmForge\Core\Session;
use RealmForge\Core\View;
use RealmForge\Engine\ActionContext;
use RealmForge\Engine\ActionResult;
use RealmForge\Engine\DayClock;
use RealmForge\Engine\Empire;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\EmpireState;
use RealmForge\Engine\TickContext;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Cornerkings\CornerKingsRuleset;

$r = EmpireFamily::ruleset('cornerkings', $dir);
check('the package loads with its own class', $r instanceof CornerKingsRuleset, true);
check('package has no problems', Rulesets::problems($dir)['cornerkings'] ?? [], []);

// The manifest
$manifest = json_decode((string)file_get_contents("$dir/cornerkings/ruleset.json"), true);
check('manifest', [$manifest['key'], $manifest['name'], $manifest['family'], $manifest['engine'], $manifest['class']],
    ['cornerkings', 'Corner Kings', 'empire', '^0.6 || ^0.7 || ^0.8 || ^0.9', 'CornerKingsRuleset']);

// The clock: 540 minutes an evening, refilled at 06:00 UTC, nothing kept, no economy tick, the story starting at 1 PM
$clock = DayClock::of($r);
check('the clock', [$clock->perDay, $clock->maxTurns, $clock->refillHour, $clock->bank, $clock->tick, $clock->unit, $clock->showsFrom],
    [540, 540, 6, false, false, 'minutes', 780]);
check('start turns, protection and the nightly hour', [$r->pace()['start_turns'], $r->pace()['protection_turns'], $r->nightlyHour()], [540, 0, 6]);
check('no land, units, buildings or people', [$r->landTypes(), $r->units(), $r->buildings(), $r->population()], [[], [], [], []]);
check('no alliances and no aid; messages on', [$r->diplomacy()['alliances'], $r->diplomacy()['aid'], $r->messages()['players']], [false, false, true]);
check('permits are not tradable, cash is money', [$r->resources()['permits']['trade'], $r->resourceWithRole('money')], [false, 'cash']);
check('the round ends on day 28, after at least 14 days', [$r->roundRules()['ends_on_day'], $r->roundRules()['min_days']], [28, 14]);
$defeat = $r->defeat();
check('defeat: start again once with protection; idle vendors are deleted after 14 days',
    [$defeat['restart']['allowed'], $defeat['restart']['max'], $defeat['restart']['protection'], $defeat['idle_days'], $defeat['idle_action']],
    [true, 1, true, 14, 'delete']);
$minutes = array_map(static fn (array $a): array => $a['turns'], $r->rulesetActions());
check('what each action costs in minutes', $minutes, [
    'stand' => [75, 75], 'style' => [20, 20], 'permits' => [25, 25], 'hire' => [40, 50], 'release' => [10, 10], 'theft' => [35, 35],
    'poach' => [40, 50], 'bribe' => [30, 30], 'police' => [40, 40], 'sabotage' => [65, 65], 'lookup' => [5, 5], 'dine' => [30, 30]]);
check('the bribe is queued for the night with a deposit', [$r->rulesetActions()['bribe']['queue'], $r->rulesetActions()['bribe']['cost']],
    ['nightly', ['cash' => 1500]]);

// A new vendor: $1,000, style item 1, no stand, no cooks, standing at 1st & Main
$s = $r->newEmpire([]);
$v = $r->vendor($s);
check('start: cash and permits', [$s->resource('cash'), $s->resource('permits')], [1000, 0]);
check('start: style, stand, place, cooks, hires', [$v['style'], $v['street'], $r->place($v['at']), $v['cooks'], $v['hires']], [1, 0, '1st & Main', [], 0]);
check('start: score is the worth, which is the cash', $r->score($s), 1000);
check('the ranking column is the cooks, even for nothing', $r->rankingColumns(new EmpireState()), ['cooks' => 0]);

/** Run an action with known dice; returns the result and the dice, which must all be used. */
function act(CornerKingsRuleset $r, string $key, EmpireState $self, ?EmpireState $target = null, array $params = [], array $rolls = [], bool $queued = false): ActionResult
{
    $dice = new Dice($rolls);
    $out = $r->perform($key, $self, $target, $params, new ActionContext(1_000_000, $dice, queued: $queued));
    if ($dice->left() !== 0) {
        throw new LogicException("$key left " . $dice->left() . ' rolls unused');
    }
    return $out;
}

/** What an action refuses with, as its error key (and parameters). */
function refused(CornerKingsRuleset $r, string $key, EmpireState $self, ?EmpireState $target = null, array $params = [], array $rolls = []): array
{
    try {
        act($r, $key, $self, $target, $params, $rolls);
    } catch (GameError $e) {
        return [$e->key, $e->params];
    }
    return ['not refused', []];
}

/** A vendor with the figures given: cash, style, street, permits and cooks (name, rate, hours). */
function vendor(CornerKingsRuleset $r, int $cash = 1000, int $style = 1, int $street = 0, int $permits = 0, array $cooks = [], int $hires = 0): EmpireState
{
    $s = $r->newEmpire([]);
    $list = array_map(static fn (array $c): array => ['name' => $c[0], 'rate' => $c[1], 'hours' => $c[2]], $cooks);
    return $s->with(['resources' => ['cash' => $cash, 'permits' => $permits], 'extra' => ['style' => $style, 'street' => $street,
        'at' => $street > 0 ? $street : 1, 'hires' => $hires, 'cooks' => $list, 'log' => []]]);
}

/** @return list<string> the names of a vendor's cooks */
function cooks(CornerKingsRuleset $r, EmpireState $s): array
{
    return array_column($r->vendor($s)['cooks'], 'name');
}

// ---------------------------------------------------------------- stands and style
// A stand at street n costs 60 x n x n: $60 at 1st, $6,000 at 10th, $588,060 at 99th
check('stand prices', [$r->standPrice(1), $r->standPrice(10), $r->standPrice(99)], [60, 6000, 588060]);
check('streets are named', array_map([$r, 'place'], [1, 2, 3, 4, 11, 12, 13, 14, 21, 22, 23, 99]),
    ['1st & Main', '2nd & Main', '3rd & Main', '4th & Main', '11th & Main', '12th & Main', '13th & Main', '14th & Main', '21st & Main',
        '22nd & Main', '23rd & Main', '99th & Main']);
// 2,000 x n x n: item 2 is $8,000, item 10 is $200,000
check('style prices', array_map([$r, 'stylePrice'], [2, 3, 4, 10]), [8000, 18000, 32000, 200000]);
check('ten style items, each named', [count($r->styleItems()), array_filter($r->styleItems(), static fn (string $k): bool => !isset((require "$dir/cornerkings/lang/en.php")["style.$k"]))], [10, []]);

$o = act($r, 'stand', $s, null, ['amount' => 3]);   // 60 x 9 = 540: $1,000 - $540
check('set up a stand at 3rd & Main', [$o->self->resource('cash'), $r->vendor($o->self)['street'], $r->vendor($o->self)['at'], $o->result['did'], $o->result['sum']],
    [460, 3, 3, 'stand', 540]);
// moving from 3rd ($540, sells back for $270) to 10th ($6,000): $5,730 net, from $10,000 leaves $4,270
$rich = vendor($r, 10000, 1, 3);
$o = act($r, 'stand', $rich, null, ['amount' => 10]);
check('a new stand sells the old back for half', [$o->self->resource('cash'), $r->vendor($o->self)['street'], $o->result['back'], $o->result['did']], [4270, 10, 270, 'stand_moved']);
// from 99th (sells back for 294,030) down to 1st ($60): the vendor gains $293,970
$o = act($r, 'stand', vendor($r, 100, 1, 99), null, ['amount' => 1]);
check('moving to a cheaper stand pays out', $o->self->resource('cash'), 100 + 294030 - 60);
// $1,000 buys up to 4th & Main ($960); 10th costs $6,000, and the refusal says so and names the best street
check('a stand needs the cash, and the refusal names the best street', refused($r, 'stand', $s, null, ['amount' => 10]),
    ['stand_cost', ['place' => '10th & Main', 'price' => 6000, 'back' => 0, 'have' => 1000, 'best' => '4th & Main']]);
check('the best street and what moving costs', [$r->bestStreet($s), $r->standCost($s, 4), $r->bestStreet($rich), $r->standCost($rich, 10)], [4, 960, 13, 5730]);
check('a vendor with $59 can afford no street', refused($r, 'stand', vendor($r, 59), null, ['amount' => 1])[0], 'stand_cost_none');
check('the same street is refused', refused($r, 'stand', $rich, null, ['amount' => 3])[0], 'same_street');
check('streets run from 1 to 99', [refused($r, 'stand', $rich, null, ['amount' => 0])[0], refused($r, 'stand', $rich, null, ['amount' => 100])[0]], ['bad_count', 'bad_count']);

$o = act($r, 'style', vendor($r, 20000));   // item 2: $8,000
check('buy style item 2', [$o->self->resource('cash'), $r->vendor($o->self)['style'], $o->result['level'], $o->result['style']], [12000, 2, 2, 'neckerchief']);
check('style costs cash', refused($r, 'style', $s)[0], 'not_enough');
check('style stops at the last item', refused($r, 'style', vendor($r, 9999999, 10))[0], 'style_maxed');
$o = act($r, 'style', vendor($r, 250000, 9));   // item 10: $200,000
check('the last style item', [$o->self->resource('cash'), $r->vendor($o->self)['style']], [50000, 10]);

$o = act($r, 'permits', vendor($r, 100), null, ['amount' => 8]);   // 8 x $12 = $96
check('buy 8 health permits', [$o->self->resource('cash'), $o->self->resource('permits'), $o->result['sum']], [4, 8, 96]);
check('permits are paid for, any amount the vendor can pay', refused($r, 'permits', vendor($r, 100), null, ['amount' => 9])[1], ['resource' => 'cash', 'need' => 108, 'have' => 100]);

// ---------------------------------------------------------------- hiring
// the chance a cook joins: 0.15 + 0.5 x (style / 10) + 0.35 x (street / 99), at most 0.95
check('join chance, first style and street', $r->joinChance(1, 1), 0.15 + 0.05 + 0.35 / 99);
check('join chance, style 1 at 3rd & Main', $r->joinChance(1, 3), 0.2 + 0.35 * 3 / 99);
check('join chance, style 5 at 50th & Main', $r->joinChance(5, 50), 0.4 + 0.35 * 50 / 99);
check('join chance is capped', $r->joinChance(10, 99), 0.95);
$stand = vendor($r, 1000, 1, 3);   // 0.2 + 0.35 x 3 / 99 = 0.2106...
// rolls: the chance (0.1 is under 0.2106: she joins), her rate (350.5 -> 350), her hours (1.2 of 0 to 2 -> the second, 10)
// and her name (3.5 of 0 to 40 -> the fourth, Tilda)
$o = act($r, 'hire', $stand, null, [], [0.1, 350.5, 1.2, 3.5]);
check('a cook joins', $r->vendor($o->self)['cooks'], [['name' => 'Tilda', 'rate' => 350, 'hours' => 10]]);
check('a hire is counted for the day', $r->vendor($o->self)['hires'], 1);
check('what the vendor is told of a hire', [$o->result['did'], $o->result['number'], $o->result['chance']], ['hired', 1, 21]);
$o = act($r, 'hire', $stand, null, [], [0.2105, 300.0, 0.5, 0.0]);   // just under the chance; the lowest rate; 8 hours; the first name
check('the lowest rate, 8 hours, the first name', $r->vendor($o->self)['cooks'], [['name' => 'Rosa', 'rate' => 300, 'hours' => 8]]);
$o = act($r, 'hire', $stand, null, [], [0.1, 420.99, 1.99, 39.99]);   // the highest rate, 10 hours, the last name
check('the highest rate, 10 hours, the last name', $r->vendor($o->self)['cooks'], [['name' => 'Clyde', 'rate' => 420, 'hours' => 10]]);
$o = act($r, 'hire', $stand, null, [], [0.9]);   // 0.9 is over 0.2106: she says no, and the minutes are spent all the same
check('a refusal hires nobody', [$r->vendor($o->self)['cooks'], $r->vendor($o->self)['hires'], $o->result['did']], [[], 0, 'hire_refused']);
check('a cook needs a stand', refused($r, 'hire', $s)[0], 'need_stand');
$four = vendor($r, 1000, 1, 3, 0, [['A', 300, 8]], 4);
check('no more than 4 hires a day', refused($r, 'hire', $four), ['hire_limit', ['max' => 4]]);
$three = vendor($r, 1000, 1, 3, 0, [['A', 300, 8]], 3);
check('the 4th hire is allowed', count($r->vendor(act($r, 'hire', $three, null, [], [0.1, 300.0, 0.5, 0.0])->self)['cooks']), 2);
$twenty = vendor($r, 1000, 1, 3, 0, array_fill(0, 20, ['A', 300, 8]));
check('no more than 20 cooks', refused($r, 'hire', $twenty), ['hire_full', ['max' => 20]]);

// letting a cook go: cook 2 of 3; the rest move up
$three = vendor($r, 1000, 1, 3, 0, [['Ann', 300, 8], ['Bea', 310, 8], ['Cy', 320, 10]]);
$o = act($r, 'release', $three, null, ['item' => 'cook_2']);
check('let a cook go', [cooks($r, $o->self), $o->result['name']], [['Ann', 'Cy'], 'Bea']);
check('there is no cook 4', refused($r, 'release', $three, null, ['item' => 'cook_4']), ['no_such_cook', ['number' => 4]]);

// ---------------------------------------------------------------- the night
// Two cooks and a stand: Ann asks $300 for 10 hours, Bea $400 for 8; $1,000 cash.
//   Ann: 300 x 10 x 0.5 = 1,500, plus odd jobs 800 (a roll of 800.5 of 700 to 901): 2,300
//   Bea: 400 x 8 x 0.4 = 1,280, plus odd jobs 700: 1,980
//   the night brings 4,280, so cash is 5,280. Then the rates drift: Ann +4% = 312, Bea -4% = 384
$two = vendor($r, 1000, 3, 7, 0, [['Ann', 300, 10], ['Bea', 400, 8]], 3);
$dice = new Dice([0.5, 800.5, 0.4, 700.0, 0.04, -0.04]);
$night = $r->nightly($two, new TickContext(random: $dice, nightly: true));
check('night: every roll used', $dice->left(), 0);
check('night: cash', $night->state->resource('cash'), 5280);
check('night: rates drift', array_column($r->vendor($night->state)['cooks'], 'rate'), [312, 384]);
check('night: the day\'s hires start again', $r->vendor($night->state)['hires'], 0);
check('night: the report', array_map(static fn (array $e): array => [$e['event'], $e['params']], $night->events()), [
    ['night_cook', ['number' => 1, 'name' => 'Ann', 'sum' => 2300]],
    ['night_cook', ['number' => 2, 'name' => 'Bea', 'sum' => 1980]],
    ['night_total', ['sum' => 4280, 'cooks' => 2]]]);
// poor business (a sabotaged stand: income x 0.5): 2,300 -> 1,150 and 1,980 -> 990
$dice = new Dice([0.5, 800.5, 0.4, 700.0, 0.0, 0.0]);
$poor = $r->nightly($two->with(['effects' => ['income' => 0.5]]), new TickContext(random: $dice, nightly: true));
check('poor business halves the night', [$poor->state->resource('cash'), $poor->params('night_total')['sum']], [1000 + 2140, 2140]);
// no stand: no odd jobs, so only 1,500 and 1,280
$dice = new Dice([0.5, 0.4, 0.0, 0.0]);
$bare = $r->nightly(vendor($r, 1000, 3, 0, 0, [['Ann', 300, 10], ['Bea', 400, 8]]), new TickContext(random: $dice, nightly: true));
check('no stand, no odd jobs', $bare->params('night_total')['sum'], 2780);
// a rate stays within 250 to 480: 480 +4% would be 499, 250 -4% would be 240
$dice = new Dice([0.85, 700.0, 0.85, 700.0, 0.04, -0.04]);
$bounds = $r->nightly(vendor($r, 0, 1, 1, 0, [['Hi', 480, 8], ['Lo', 250, 8]]), new TickContext(random: $dice, nightly: true));
check('rates stay within bounds', array_column($r->vendor($bounds->state)['cooks'], 'rate'), [480, 250]);
// a quiet night: no cooks, no dice
$quiet = $r->nightly(vendor($r, 1000, 1, 3, 0, [], 2), new TickContext(random: new Dice([]), nightly: true));
check('a quiet night', [$quiet->state->resource('cash'), $quiet->has('night_quiet'), $r->vendor($quiet->state)['hires']], [1000, true, 0]);
// what rivals did since the last night is in the morning report, and starts again empty
$told = vendor($r, 1000, 1, 3)->with(['extra' => ['style' => 1, 'street' => 3, 'at' => 3, 'hires' => 0, 'cooks' => [],
    'log' => [['k' => 'theft', 'sum' => 200], ['k' => 'fine', 'sum' => 100], ['k' => 'closed', 'name' => 'Rosa'], ['k' => 'poached', 'name' => 'Ines'],
        ['k' => 'sabotaged']]]]);
$report = $r->nightly($told, new TickContext(random: new Dice([]), nightly: true));
check('the morning report tells of thefts, fines, closures, poaching and sabotage', array_map(static fn (array $e): array => [$e['event'], $e['params']],
    array_slice($report->events(), 1)), [['night_theft', ['sum' => 200]], ['night_fine', ['sum' => 100]], ['night_closed', ['name' => 'Rosa']],
    ['night_poached', ['name' => 'Ines']], ['night_sabotaged', []]]);
check('and the log starts again', $r->vendor($report->state)['log'], []);

// ---------------------------------------------------------------- against a rival
$me = vendor($r, 500, 1, 3);
$them = vendor($r, 10000, 1, 3);
// theft: under 0.40 takes a share (a roll of 0.05 to 0.15) of the target's cash; 0.40 to 0.65 finds nothing; 0.65 to 0.90 is
// noticed and runs; above that is caught and loses all of its own cash
$o = act($r, 'theft', $me, $them, [], [0.2, 0.1]);   // 10% of $10,000
check('theft takes a share', [$o->self->resource('cash'), $o->target->resource('cash'), $o->result], [1500, 9000, ['did' => 'theft_took', 'sum' => 1000]]);
check('the victim is told, named, and it goes in the morning report', [$o->notices[0]['side'], $o->notices[0]['event'], $o->notices[0]['named'], $r->vendor($o->target)['log']],
    ['target', 'theft_took', true, [['k' => 'theft', 'sum' => 1000]]]);
$o = act($r, 'theft', $me, $them, [], [0.0, 0.05]);
check('the smallest share', $o->target->resource('cash'), 9500);
$o = act($r, 'theft', $me, $them, [], [0.5]);
check('theft finds nothing', [$o->self->resource('cash'), $o->target->resource('cash'), $o->result['did'], $o->notices[0]['event']], [500, 10000, 'theft_empty', 'theft_empty']);
$o = act($r, 'theft', $me, $them, [], [0.7]);
check('theft is noticed', [$o->self->resource('cash'), $o->target->resource('cash'), $o->result['did'], $o->notices[0]['event']], [500, 10000, 'theft_spotted', 'theft_spotted']);
$o = act($r, 'theft', $me, $them, [], [0.95]);
check('a thief who is caught loses all of their own cash', [$o->self->resource('cash'), $o->target->resource('cash'), $o->result, $o->notices[0]['named']],
    [0, 10000, ['did' => 'theft_caught', 'sum' => 500], true]);
$o = act($r, 'theft', $me, vendor($r, 0, 1, 3), [], [0.2, 0.1]);
check('a theft from an empty till takes nothing and is not logged', [$o->self->resource('cash'), $r->vendor($o->target)['log']], [500, []]);

// poaching: 0.3 + 0.4 x (style difference / 10) + 0.2 x (street difference / 99), from 0.05 to 0.8
check('poach chance, equal', $r->poachChance(1, 3, 1, 3), 0.3);
check('poach chance, better style and street', $r->poachChance(5, 50, 1, 10), 0.3 + 0.4 * 4 / 10 + 0.2 * 40 / 99);
check('poach chance, worse style is floored', $r->poachChance(1, 3, 10, 3), 0.05);
check('poach chance is capped', $r->poachChance(10, 99, 1, 1), 0.8);
$rival = vendor($r, 3000, 1, 3, 0, [['Xia', 310, 8], ['Yul', 330, 10]]);
// a roll of 0.2 is under 0.3: she comes; 1.5 of 0 to 2 picks the second of their cooks
$o = act($r, 'poach', $me, $rival, [], [0.2, 1.5]);
check('a cook is poached, with her rate and hours', [$r->vendor($o->self)['cooks'], cooks($r, $o->target), $o->result['name'], $r->vendor($o->target)['log']],
    [[['name' => 'Yul', 'rate' => 330, 'hours' => 10]], ['Xia'], 'Yul', [['k' => 'poached', 'name' => 'Yul']]]);
$o = act($r, 'poach', $me, $rival, [], [0.2, 0.0]);
check('the first cook can be poached too', cooks($r, $o->target), ['Yul']);
$o = act($r, 'poach', $me, $rival, [], [0.5]);
check('she may refuse, and the rival is told', [cooks($r, $o->self), cooks($r, $o->target), $o->result['did'], $o->notices[0]['event'], $o->notices[0]['named']],
    [[], ['Xia', 'Yul'], 'poach_failed', 'poach_failed', true]);
check('poaching needs a stand of your own', refused($r, 'poach', $s, $rival)[0], 'need_stand');
check('and a rival with cooks', refused($r, 'poach', $me, $them)[0], 'target_no_cooks');
check('and room for another cook', refused($r, 'poach', $twenty, $rival)[0], 'hire_full');

// the inspector: the order took a $1,500 deposit, so this vendor holds $500 - 1,500 less...: the vendor here has paid already.
// A bribe rolled at 400 (of 150 to 1,500) gives back 1,500 - 400 = 1,100.
$crew = vendor($r, 5000, 1, 3, 2, [['Ann', 300, 8], ['Bea', 310, 8], ['Cy', 320, 10], ['Di', 330, 10]]);   // 2 permits cover cooks 1 and 2
$o = act($r, 'bribe', $me, $crew, ['item' => 'cook_3'], [400.0], true);
check('the inspector closes a cook the permits do not cover', [cooks($r, $o->target), $o->self->resource('cash')], [['Ann', 'Bea', 'Di'], 500 + 1100]);
check('the briber and the vendor are told', array_map(static fn (array $n): array => [$n['side'], $n['event'], $n['named']], $o->notices),
    [['self', 'bribe_worked', true], ['target', 'cook_closed', true]]);
check('the closure is in the morning report', $r->vendor($o->target)['log'], [['k' => 'closed', 'name' => 'Cy']]);
$o = act($r, 'bribe', $me, $crew, ['item' => 'cook_2'], [150.0], true);
check('a cook a permit covers is safe, and only the briber is told', [cooks($r, $o->target), $o->self->resource('cash'), array_column($o->notices, 'side'),
    $o->notices[0]['event'], $r->vendor($o->target)['log']], [['Ann', 'Bea', 'Cy', 'Di'], 500 + 1350, ['self'], 'bribe_failed', []]);
$o = act($r, 'bribe', $me, $crew, ['item' => 'cook_9'], [1500.9], true);
check('a cook who is not there is no loss to the target, and the largest bribe returns nothing', [cooks($r, $o->target), $o->self->resource('cash'), $o->notices[0]['event']],
    [['Ann', 'Bea', 'Cy', 'Di'], 500, 'bribe_failed']);
$o = act($r, 'bribe', $me, vendor($r, 5000, 1, 3, 0, [['Ann', 300, 8]]), ['item' => 'cook_1'], [200.0], true);
check('with no permits the first cook is closed', cooks($r, $o->target), []);

// a police tip: 55% a fine of 8% of the target's cash (at least $100, at most what it has); else a hoax
$o = act($r, 'police', $me, $them, [], [0.3]);
check('a police fine', [$o->target->resource('cash'), $o->result, $r->vendor($o->target)['log']], [9200, ['did' => 'police_fined', 'sum' => 800], [['k' => 'fine', 'sum' => 800]]]);
$o = act($r, 'police', $me, vendor($r, 500), [], [0.3]);
check('the fine is at least $100', $o->target->resource('cash'), 400);
$o = act($r, 'police', $me, vendor($r, 60), [], [0.3]);
check('and never more than the vendor has', $o->target->resource('cash'), 0);
$o = act($r, 'police', $me, $them, [], [0.6]);
check('a hoax costs the target nothing and tells it who sent them', [$o->target->resource('cash'), $o->notices[0]['event'], $o->notices[0]['named']], [10000, 'police_hoax', true]);

// sabotage: under 0.5 the stand is wrecked (no refund) and business is poor for 72 hours; to 0.85 it fizzles; above, it backfires
$o = act($r, 'sabotage', $me, $them, [], [0.3]);
check('sabotage wrecks the stand', [$r->vendor($o->target)['street'], $o->target->resource('cash'), $o->effects], [0, 10000,
    [['side' => 'target', 'modifier' => 'income', 'value' => 0.5, 'minutes' => 4320]]]);
check('and the vendor is told', [$o->notices[0]['event'], $o->notices[0]['params'], $r->vendor($o->target)['log']], ['sabotaged', ['hours' => 72], [['k' => 'sabotaged']]]);
$o = act($r, 'sabotage', $me, $them, [], [0.6]);
check('sabotage can fizzle', [$r->vendor($o->target)['street'], $o->effects, $o->notices[0]['event']], [3, [], 'sabotage_fizzled']);
$big = vendor($r, 500, 5, 3);
$o = act($r, 'sabotage', $big, $them, [], [0.95]);
check('sabotage can backfire on the saboteur\'s best style item', [$r->vendor($o->self)['style'], $r->vendor($o->target)['street'], $o->result['did'], $o->notices[0]['event']],
    [4, 3, 'sabotage_backfired', 'sabotage_backfired']);
$o = act($r, 'sabotage', $me, $them, [], [0.95]);
check('but never below style item 1', [$r->vendor($o->self)['style'], $o->result['did']], [1, 'sabotage_backfired_safe']);
check('there is no stand to sabotage', refused($r, 'sabotage', $me, $s)[0], 'target_no_stand');
// poor business as the engine holds it: a timed modifier on income
check('poor business is a modifier on income', $r->modifier($them->with(['effects' => ['income' => 0.5]]), 'income'), 0.5);

// looking up a rival shows everything, and tells them
$o = act($r, 'lookup', $me, vendor($r, 777, 4, 12, 2, [['Ann', 300, 8], ['Bea', 310, 10], ['Cy', 320, 10]], 2));
check('look up: the figures', [$o->result['did'], $o->result['sum'], $o->result['place'], $o->result['standing'], $o->result['style'], $o->result['level'],
    $o->result['permits'], $o->result['cooks'], $o->result['hires'], $o->result['detail']],
    ['lookup', 777, '12th & Main', 'stand', 'cooks_cap', 4, 2, 3, 2, '1. Ann $300/h x 8 h (permit); 2. Bea $310/h x 10 h (permit); 3. Cy $320/h x 10 h']);
check('look up: both are told, and nothing changes', [array_map(static fn (array $n): string => $n['side'] . ':' . $n['event'], $o->notices), $o->target->resource('cash')],
    [['self:lookup_report', 'target:looked_up'], 777]);
$o = act($r, 'lookup', $me, $s);
check('look up: a vendor with nothing', [$o->result['did'], $o->result['standing'], $o->result['place'], $o->result['cooks']], ['lookup_nocooks', 'none', '1st & Main', 0]);

// ---------------------------------------------------------------- winning
$ready = vendor($r, 1000000, 10);
$o = act($r, 'dine', $ready);
check('buying the diner ends the round with the vendor as its winner', [$o->self->resource('cash'), $o->endRound, $o->news[0]['event']],
    [0, ['winner' => 'self', 'reason' => 'diner_bought'], 'diner_bought']);
check('the diner needs $1,000,000', refused($r, 'dine', vendor($r, 999999, 10)), ['diner_cash', ['need' => 1000000, 'have' => 999999]]);
check('and the best style item', refused($r, 'dine', vendor($r, 2000000, 9))[0], 'diner_style');
check('and no cooks', refused($r, 'dine', vendor($r, 2000000, 10, 3, 0, [['Ann', 300, 8]]))[0], 'diner_cooks');
$o = act($r, 'dine', vendor($r, 1500000, 10, 3));
check('the stand does not matter, and change stays', [$o->self->resource('cash'), $o->endRound['winner']], [500000, 'self']);

// ---------------------------------------------------------------- going broke
check('under $60 with no stand and no cooks is broke', $r->defeated(vendor($r, 59)), ['state' => 'out', 'reason' => 'broke']);
check('$60 is enough to start again', $r->defeated(vendor($r, 60)), null);
check('a stand keeps a vendor in', $r->defeated(vendor($r, 0, 1, 1)), null);
check('so does a cook', $r->defeated(vendor($r, 0, 1, 0, 0, [['Ann', 300, 8]])), null);

// ---------------------------------------------------------------- the score
// cash 1,000 + 300 x 8 + 400 x 10 = 7,400 (what the cooks ask for their hours, not what they earn), plus what the vendor put
// into its stand and style: the stand at 3rd & Main is $540, style items 2 and 3 are $8,000 and $18,000
$cooked = [['Ann', 300, 8], ['Bea', 400, 10]];
check('score is cash plus what the cooks ask, plus the stand', $r->score(vendor($r, 1000, 1, 3, 0, $cooked)), 7400 + 540);
check('and the style items bought', $r->score(vendor($r, 1000, 3, 3, 0, $cooked)), 7400 + 540 + 8000 + 18000);
check('the style item a vendor starts with was never bought, so it adds nothing',
    [$r->invested($r->vendor(vendor($r, 0, 1, 0))), $r->invested($r->vendor(vendor($r, 0, 2, 0)))], [0, 8000]);
// buying is a swap of cash for worth, so the score does not drop when a vendor buys an item or a stand late in the round
$rich = vendor($r, 500000, 4, 20, 0, $cooked);
$before = $r->score($rich);
check('buying the next style item leaves the score as it was', $r->score(act($r, 'style', $rich)->self), $before);
// 60 x 90 x 90 = $486,000, and the old stand ($24,000) sells back for $12,000
check('moving to a dearer stand costs the score only what the old one does not sell back for',
    $r->score(act($r, 'stand', $rich, null, ['amount' => 90])->self), $before - 12000);
check('a stand wrecked by sabotage takes its price off the score', $r->score(act($r, 'sabotage', vendor($r, 5000, 4, 3), $rich, [], [0.3])->target), $before - 24000);
// the diner is the dearest thing in the game after the style items: it costs more than the last item, and the whole climb
// (items 2 to 10 and the diner) stays under what a strong vendor with a full stable can have saved in a long round
$diner = (int)$r->corner()['diner']['price'];
$climb = $diner + array_sum(array_map([$r, 'stylePrice'], range(2, 10)));
check('the diner costs more than the last style item, and the climb is 1.5 to 2 million', [$diner > $r->stylePrice(10), $climb >= 1500000 && $climb <= 2000000], [true, true]);
check('ranking column: the cooks', $r->rankingColumns(vendor($r, 1000, 1, 3, 0, [['Ann', 300, 8], ['Bea', 400, 10]])), ['cooks' => 2]);
check('which cooks the permits cover', array_map(static fn (int $n): bool => CornerKingsRuleset::covered(2, $n), [1, 2, 3]), [true, true, false]);

// ---------------------------------------------------------------- the corner section's own checks
$config = Rulesets::load('cornerkings', $dir);
/** The problems a changed config gives. */
$bad = static function (callable $change) use ($config): string {
    $c = $config;
    $change($c);
    try {
        new CornerKingsRuleset($c);
    } catch (InvalidRulesetException $e) {
        return implode("\n", $e->problems);
    }
    return 'accepted';
};
check('the real config has no problems', CornerKingsRuleset::check($config), []);
check('a missing corner section', str_contains($bad(static function (array &$c): void { unset($c['corner']); }), 'corner must be a section'), true);
check('a stand price of 0', str_contains($bad(static function (array &$c): void { $c['corner']['stand']['price'] = 0; }), 'corner.stand.price'), true);
check('streets must match the action\'s limit', str_contains($bad(static function (array &$c): void { $c['corner']['stand']['streets'] = 50; }), 'ruleset_actions.stand.max_amount'), true);
check('a refund over 1', str_contains($bad(static function (array &$c): void { $c['corner']['stand']['refund'] = 1.5; }), 'corner.stand.refund'), true);
check('repeated style items', str_contains($bad(static function (array &$c): void { $c['corner']['style']['items'][1] = 'apron'; }), 'corner.style.items'), true);
check('a style start past the items', str_contains($bad(static function (array &$c): void { $c['corner']['style']['start'] = 11; }), 'corner.style.start'), true);
check('a negative permit price', str_contains($bad(static function (array &$c): void { $c['corner']['permits']['price'] = -1; }), 'corner.permits.price'), true);
check('a cook limit with no release items for them', str_contains($bad(static function (array &$c): void { $c['corner']['cooks']['max'] = 25; }), 'ruleset_actions.release.items'), true);
check('a rate range the wrong way round', str_contains($bad(static function (array &$c): void { $c['corner']['cooks']['rate'] = [420, 300]; }), 'corner.cooks.rate'), true);
check('rate bounds that leave out the new cooks\' rates', str_contains($bad(static function (array &$c): void { $c['corner']['cooks']['rate_bounds'] = [320, 480]; }), 'corner.cooks.rate_bounds'), true);
check('no hours', str_contains($bad(static function (array &$c): void { $c['corner']['cooks']['hours'] = []; }), 'corner.cooks.hours'), true);
check('no names', str_contains($bad(static function (array &$c): void { $c['corner']['cooks']['names'] = ['Ann 2']; }), 'corner.cooks.names'), true);
check('a join cap over 1', str_contains($bad(static function (array &$c): void { $c['corner']['join']['max'] = 1.2; }), 'corner.join.max'), true);
check('an earn roll of 0', str_contains($bad(static function (array &$c): void { $c['corner']['night']['earn'] = [0, 0.8]; }), 'corner.night.earn'), true);
check('theft shares that add up to over 1', str_contains($bad(static function (array &$c): void { $c['corner']['theft']['take'] = 0.6; }), 'corner.theft'), true);
check('a poach range the wrong way round', str_contains($bad(static function (array &$c): void { $c['corner']['poach']['min'] = 0.9; }), 'corner.poach.min'), true);
check('a bribe that does not match the deposit', str_contains($bad(static function (array &$c): void { $c['corner']['bribe']['max'] = 1000; }), 'ruleset_actions.bribe.cost'), true);
check('a bribe that is not queued', str_contains($bad(static function (array &$c): void { unset($c['ruleset_actions']['bribe']['queue']); }), 'ruleset_actions.bribe.queue'), true);
check('a police fine of 0', str_contains($bad(static function (array &$c): void { $c['corner']['police']['fine'] = 0; }), 'corner.police.fine'), true);
check('sabotage that works and fizzles over 1', str_contains($bad(static function (array &$c): void { $c['corner']['sabotage']['works'] = 0.8; }), 'corner.sabotage'), true);
check('poor business for no hours', str_contains($bad(static function (array &$c): void { $c['corner']['sabotage']['hours'] = 0; }), 'corner.sabotage.hours'), true);
check('a diner at no price', str_contains($bad(static function (array &$c): void { $c['corner']['diner']['price'] = 0; }), 'corner.diner.price'), true);
check('a broke line that is not a number', str_contains($bad(static function (array &$c): void { $c['corner']['broke']['cash'] = '60'; }), 'corner.broke.cash'), true);
check('a missing action', str_contains($bad(static function (array &$c): void { unset($c['ruleset_actions']['lookup'], $c['computer']['actions']['lookup']); }), 'ruleset_actions.lookup is missing'), true);
check('the engine\'s own sections are still checked', str_contains($bad(static function (array &$c): void { $c['pace']['turns_per_day'] = 0; }), 'pace'), true);

// ---------------------------------------------------------------- its wording and its pages
$lang = require "$dir/cornerkings/lang/en.php";
// vendors run carts on a street, so no engine line may still speak of a realm
check('no engine line is left speaking of a realm', realmLinesLeft($engine, "$dir/cornerkings/lang/en.php"), []);
check('placeholders the engine never fills', unfilledPlaceholders($engine, "$dir/cornerkings/lang/en.php"), []);
foreach (['stand', 'style', 'permits', 'hire', 'release', 'theft', 'poach', 'bribe', 'police', 'sabotage', 'lookup', 'dine'] as $a) {
    $missing = array_filter(["action.$a", "hint.$a"], static fn (string $k): bool => !isset($lang[$k]));
    if ($missing !== []) {
        check("wording for the $a action", $missing, []);
    }
}
$names = namesWork($engine, 'cornerkings', "$dir/cornerkings/lang/en.php", [
    'term.empire' => 'vendor', 'term.empires' => 'vendors', 'page.my_empire' => 'My cart', 'page.found' => 'Start vending',
    'page.actions' => 'Street work']);
check('names', $names ?? [], []);
$modifiers = roundModifiersWork($r, []);
if ($modifiers !== null) {
    check('round modifiers work', $modifiers, []);
}

// The wording of every outcome, every notice and every report line the checks above produced, filled in with its own numbers
$tmp = sys_get_temp_dir() . '/rf-ck-' . getmypid();
@mkdir("$tmp/engine", 0777, true);
@mkdir("$tmp/cornerkings", 0777, true);
copy("$engine/lang/engine/en.php", "$tmp/engine/en.php");
copy("$dir/cornerkings/lang/en.php", "$tmp/cornerkings/en.php");
$words = new Lang('cornerkings', 'en', $tmp);
$lines = [];
$fresh = [$me, $them, $rival, $crew, $stand, $big];
$lookups = [act($r, 'lookup', $me, vendor($r, 777, 4, 12, 2, [['Ann', 300, 8]], 2)), act($r, 'lookup', $me, $s)];
$results = [
    act($r, 'stand', $rich, null, ['amount' => 10]), act($r, 'stand', $s->with(['resources' => ['cash' => 9000, 'permits' => 0]]), null, ['amount' => 3]),
    act($r, 'style', vendor($r, 20000)), act($r, 'permits', vendor($r, 100), null, ['amount' => 8]),
    act($r, 'hire', $stand, null, [], [0.1, 350.5, 1.2, 3.5]), act($r, 'hire', $stand, null, [], [0.9]), act($r, 'release', $three, null, ['item' => 'cook_2']),
    act($r, 'theft', $me, $them, [], [0.2, 0.1]), act($r, 'theft', $me, $them, [], [0.5]), act($r, 'theft', $me, $them, [], [0.7]), act($r, 'theft', $me, $them, [], [0.95]),
    act($r, 'poach', $me, $rival, [], [0.2, 1.5]), act($r, 'poach', $me, $rival, [], [0.5]),
    act($r, 'bribe', $me, $crew, ['item' => 'cook_3'], [400.0], true), act($r, 'bribe', $me, $crew, ['item' => 'cook_2'], [400.0], true),
    act($r, 'police', $me, $them, [], [0.3]), act($r, 'police', $me, $them, [], [0.6]),
    act($r, 'sabotage', $me, $them, [], [0.3]), act($r, 'sabotage', $me, $them, [], [0.6]), act($r, 'sabotage', $big, $them, [], [0.95]),
    act($r, 'sabotage', $me, $them, [], [0.95]), act($r, 'dine', $ready), ...$lookups];
foreach ($results as $out) {
    $lines[] = $words->t('did.' . $out->result['did'], $out->result + ['resource' => 'cash']);
    foreach ($out->notices as $n) {
        $lines[] = $words->t('news.' . $n['event'], $n['params'] + ['empire' => 'Tasty Tom', 'resource' => 'cash']);
    }
    foreach ($out->news as $n) {
        $lines[] = $words->t('news.' . $n['event'], $n['params'] + ['empire' => 'Tasty Tom']);
    }
}
foreach ([$night, $report, $quiet] as $n) {
    foreach ($n->events() as $e) {
        $lines[] = $words->t('event.' . $e['event'], $e['params'] + ['resource' => 'cash']);
    }
}
$lines[] = $words->t('did.queued');
check('every line the actions produce is worded, with nothing left unfilled', array_values(array_filter($lines, static fn (string $l): bool => preg_match('/\{[A-Za-z_.:]+\}/', $l) === 1)), []);
check('a hire is worded', $words->t('did.hired', ['name' => 'Tilda', 'number' => 1, 'rate' => 350, 'hours' => 10, 'chance' => 21]),
    'Tilda joins you as cook 1: she asks $350 an hour and works 10 hours. (21% chance of her saying yes)');
check('a look-up is worded', $words->t('did.lookup_nocooks', $lookups[1]->result + ['resource' => 'cash']),
    'You looked them up: $1,000 in cash, no stand (standing at 1st & Main), the Clean apron (style item 1), 0 health permits and no cooks.');
check('the engine\'s own line for a refusal is used', $words->t('error.not_enough', ['resource' => 'cash', 'need' => 6000, 'have' => 1000]),
    'You need 6,000 Cash but have 1,000.');
check('the wording of the refusals this game adds', array_values(array_filter(array_map(static fn (string $k): string => $words->t("error.$k",
    ['place' => '3rd & Main', 'max' => 4, 'number' => 4, 'need' => 1000000, 'have' => 1]), ['same_street', 'style_maxed', 'need_stand', 'hire_full',
    'hire_limit', 'no_such_cook', 'target_no_cooks', 'target_no_stand', 'diner_cash', 'diner_style', 'diner_cooks']),
    static fn (string $l): bool => preg_match('/\{[A-Za-z_.:]+\}/', $l) === 1)), []);

// The vendor's page and the actions page, rendered with the engine's own view code
$session = new Session();
$csrf = new class ($session) extends Csrf {
    public function token(): string
    {
        return str_repeat('a', 64);
    }
};
$view = new View(['lang' => $words, 'csrf' => $csrf, 'rules' => $r], "$dir/cornerkings/views");
$heads = rankingHeadings($r, $view, ['cooks' => 2]);
if ($heads !== null) {
    check('the rankings show cooks and the worth, with no land or population', $heads, ['#', 'Vendor', 'Cooks', 'Worth']);
}
$empire = new Empire(1, 1, 1, 'Tasty Tom', vendor($r, 7700, 4, 12, 2, [['Ann', 300, 8], ['Bea', 310, 10], ['Cy', 320, 10]], 2), turns: 310, score: 9999);
$shown = [
    'title' => 'Tasty Tom', 'empire' => $empire, 'rules' => $r, 'flash' => null, 'report' => [], 'night' => ['Ann took in $2,000.'], 'protected' => 0,
    'clock' => ['unit' => 'minutes', 'left' => 310, 'per_day' => 540, 'resets_at' => 1_000_000 + 7200, 'shows_at' => 1090], 'banks' => false,
    'ticks' => false, 'news' => [['created_at' => 1_000_000, 'event' => 'theft_took', 'params' => ['sum' => 50, 'empire' => 'Rival']]],
    'bonuses' => ['totals' => [], 'sources' => []], 'now' => 1_000_000, 'tabs' => ['/empire' => 'Vendor', '/empire/actions' => 'Street work'],
    'counts' => [], 'pools' => null, 'poolDefs' => []];
$page = $view->render('empire/show', $shown, null);
check('the vendor page shows the stand, the style, the permits, the hires and the cooks',
    array_map(static fn (string $t): bool => str_contains($page, $t), ['12th &amp; Main', 'Cook&#039;s cap', '(item 4 of 10)', 'Hires today</dt><dd>2 of 4 (2 left)',
        'Ann', 'Bea', 'Cy', 'Covered by a permit', 'Not covered', 'Worth</dt><dd>$9,999', 'Since your last visit', 'Ann took in $2,000.',
        'It is 6:10 PM on the street', 'value="cook_3"']),
    array_fill(0, 14, true));
check('the vendor page names no land, people or buildings', array_map(static fn (string $t): bool => str_contains($page, $t), ['acres', 'Population', 'Buildings', 'Forces']),
    array_fill(0, 4, false));
$others = [['empire_id' => 2, 'name' => 'Pat\'s Pies'], ['empire_id' => 3, 'name' => 'Noodle Nina']];
$actionsPage = $view->render('empire/actions-actions', ['title' => 'Street work', 'empire' => $empire, 'rules' => $r, 'page' => 'actions', 'back' => '/empire/actions',
    'actions' => $r->rulesetActions(), 'queued' => [['queued_id' => 1, 'action' => 'bribe', 'target_id' => 2, 'params' => ['item' => 'cook_2'], 'due_at' => null]],
    'protected' => false, 'others' => $others, 'turnUnit' => 'minutes', 'flash' => null, 'tabs' => [], 'counts' => [],
    'outcome' => ['action' => 'act', 'result' => ['result' => $results[0]->result, 'turns' => 75]]], null);
check('the actions page has a form for every action, rivals chosen by name',
    [substr_count($actionsPage, 'name="action" value="'), str_contains($actionsPage, 'Pat&#039;s Pies') || str_contains($actionsPage, 'Pat&apos;s Pies') || str_contains($actionsPage, 'Pat\'s Pies'),
        str_contains($actionsPage, '<select id="ra_stand_amount" name="amount">') && str_contains($actionsPage, '1st &amp; Main: $60</option>')
            && !str_contains($actionsPage, '>12th &amp; Main:') && str_contains($actionsPage, 'disabled>99th &amp; Main: $588,060 (more than you have)'), str_contains($actionsPage, 'Which of their cooks'), str_contains($actionsPage, 'Cook 3: Cy')],
    [12, true, true, true, true]);
check('the actions page says what happened and what is waiting', [str_contains($actionsPage, 'You moved your stand to 10th &amp; Main'),
    str_contains($actionsPage, 'It cost 1 h 15 min'), str_contains($actionsPage, 'Waiting for tonight'), str_contains($actionsPage, 'Cook 2')], [true, true, true, true]);
// A new vendor ($1,000, no stand, nothing done yet): the street list offers 1st to 4th and greys out the rest
$fresh = new Empire(2, 1, 1, 'New Nell', $r->newEmpire([]), turns: 540, score: 1000);
$freshPage = $view->render('empire/actions-actions', ['title' => 'Street work', 'empire' => $fresh, 'rules' => $r, 'page' => 'actions', 'back' => '/empire/actions',
    'actions' => $r->rulesetActions(), 'queued' => [], 'protected' => false, 'others' => $others, 'turnUnit' => 'minutes', 'flash' => null, 'tabs' => [],
    'counts' => [], 'outcome' => null], null);
check('a new vendor\'s street list', [str_contains($freshPage, '<option value="4" selected>4th &amp; Main: $960</option>'),
    str_contains($freshPage, '<option value="5" disabled>5th &amp; Main: $1,500 (more than you have)</option>')], [true, true]);
// The game's own web paths (RealmForge 0.6, docs/RULESETS.md "Paths"): the map, and both pages' links and forms written with it
if (method_exists($r, 'paths') && class_exists(\RealmForge\Core\GamePaths::class)) {
    $gamePaths = new \RealmForge\Core\GamePaths($r->paths());
    check('paths: the vendor\'s pages live on the cart, street work on the street, notes under /notes',
        array_map([$gamePaths, 'url'], ['/empire', '/empire/bank', '/empire/actions', '/empire/actions/rivals', '/empire/act/act', '/empire/new',
            '/empire/abdicate', '/messages', '/messages/3', '/rankings']),
        ['/cart', '/cart/bank', '/cart/street', '/cart/street/rivals', '/cart/act/act', '/cart/open', '/cart/pack-up', '/notes', '/notes/3', '/rankings']);
    $pathed = [$view->render('empire/show', ['paths' => $gamePaths] + $shown, null),
        $view->render('empire/actions-actions', ['title' => 'Street work', 'empire' => $empire, 'rules' => $r, 'page' => 'actions',
            'back' => $gamePaths->url('/empire/actions'), 'actions' => $r->rulesetActions(), 'queued' => [], 'protected' => false, 'others' => $others,
            'turnUnit' => 'minutes', 'flash' => null, 'tabs' => [], 'counts' => [], 'outcome' => null, 'paths' => $gamePaths], null)];
    check('paths: both pages link and post to the cart, never to an /empire path',
        array_map(static fn (string $p): array => [str_contains($p, 'action="/cart/act/act"'), str_contains($p, '"/empire')], $pathed),
        [[true, false], [true, false]]);
    check('paths: the vendor page links to Street work and comes back to it', [str_contains($pathed[0], 'href="/cart/street"'),
        str_contains($pathed[0], 'name="back" value="/cart/street"')], [true, true]);
}
// The admin's player editor (RealmForge 0.5 with the editor hooks): the vendor's own state as fields, and each field set
if (method_exists($r, 'editorFields') && class_exists(\RealmForge\Engine\EditorContext::class)) {
    // nothing here touches the database, so the lightest valid context is a Database that never connects
    $editor = new \RealmForge\Engine\EditorContext(new \RealmForge\Core\Database(['database' => []]), 7, 1, 1, 1_000_000);
    $base = vendor($r, 5000, 3, 7, 2, [['Ana', 300, 8], ['Bo', 400, 10]], 2);
    $sample = $base->with(['extra' => ['log' => [['k' => 'theft', 'sum' => 5]]] + $base->extra]);
    $set = static fn (string $field, string|int|float|bool $value, EmpireState $from): EmpireState => $r->editorSet($field, $value, $from, $editor);
    $unset = static function (string $field, string|int $value, EmpireState $from) use ($set): string {
        try {
            $set($field, $value, $from);
        } catch (GameError $e) {
            return $e->key;
        }
        return 'not refused';
    };
    $fields = $r->editorFields($sample, $editor);
    $byName = array_column($fields, null, 'name');
    check('editor: the fields, in order', array_column($fields, 'name'), ['', 'street', 'style', 'hires', 'cooks',
        'cook_1[name]', 'cook_1[rate]', 'cook_1[hours]', 'cook_2[name]', 'cook_2[rate]', 'cook_2[hours]']);
    check('editor: types and groups', [array_column($fields, 'type'), array_column($fields, 'group')], [
        ['note', 'number', 'number', 'number', 'number', 'text', 'number', 'number', 'text', 'number', 'number'],
        ['Stand', 'Stand', 'Stand', 'Cooks', 'Cooks', 'Cook 1', 'Cook 1', 'Cook 1', 'Cook 2', 'Cook 2', 'Cook 2']]);
    check('editor: current values', array_column(array_slice($fields, 1), 'value', 'name'), ['street' => '7', 'style' => '3', 'hires' => '2', 'cooks' => '2',
        'cook_1[name]' => 'Ana', 'cook_1[rate]' => '300', 'cook_1[hours]' => '8', 'cook_2[name]' => 'Bo', 'cook_2[rate]' => '400', 'cook_2[hours]' => '10']);
    check('editor: limits come from the corner section', [$byName['street']['min'], $byName['street']['max'], $byName['style']['min'], $byName['style']['max'],
        $byName['hires']['min'], $byName['hires']['max'], $byName['cooks']['min'], $byName['cooks']['max'], $byName['cook_1[rate]']['min'],
        $byName['cook_1[rate]']['max'], $byName['cook_1[hours]']['min'], $byName['cook_1[hours]']['max'], $byName['cook_1[name]']['max_length']],
        ['0', '99', '1', '10', '0', '4', '0', '20', '250', '480', '8', '10', 24]);
    check('editor: a vendor with no cooks lists the stand and the two counts', array_column($r->editorFields($r->newEmpire([]), $editor), 'name'),
        ['', 'street', 'style', 'hires', 'cooks']);

    // the stand: a street also moves where the vendor stands; no stand leaves the last street as it was
    $moved = $set('street', 12, $sample);
    check('editor: street', [$r->vendor($moved)['street'], $r->vendor($moved)['at']], [12, 12]);
    $none = $set('street', 0, $moved);
    check('editor: no stand keeps the last street', [$r->vendor($none)['street'], $r->vendor($none)['at'], $r->place($r->vendor($none)['at'])], [0, 12, '12th & Main']);
    check('editor: style and hires', [$r->vendor($set('style', 10, $sample))['style'], $r->vendor($set('hires', 0, $sample))['hires']], [10, 0]);
    check('editor: the rest of the state is left alone', [$set('street', 5, $sample)->resources, $r->vendor($set('style', 4, $sample))['cooks'], $r->vendor($set('hires', 4, $sample))['log']],
        [['cash' => 5000, 'permits' => 2], [['name' => 'Ana', 'rate' => 300, 'hours' => 8], ['name' => 'Bo', 'rate' => 400, 'hours' => 10]], [['k' => 'theft', 'sum' => 5]]]);

    // the cooks: new ones are plain (middle rate, lower middle hours, a name the vendor does not have), fewer lets the last go
    $more = $set('cooks', 4, $sample);
    check('editor: more cooks join as the config would have them, with no dice', $r->vendor($more)['cooks'],
        [['name' => 'Ana', 'rate' => 300, 'hours' => 8], ['name' => 'Bo', 'rate' => 400, 'hours' => 10], ['name' => 'Rosa', 'rate' => 360, 'hours' => 8], ['name' => 'Ines', 'rate' => 360, 'hours' => 8]]);
    check('editor: adding cooks is no hire', $r->vendor($more)['hires'], 2);
    check('editor: fewer cooks lets the last ones go; none empties the list', [array_column($r->vendor($set('cooks', 1, $sample))['cooks'], 'name'), $r->vendor($set('cooks', 0, $sample))['cooks']], [['Ana'], []]);
    $full = $set('cooks', 20, $sample);
    check('editor: twenty cooks fill the stand, with twenty different names', [count($r->vendor($full)['cooks']), count(array_unique(cooks($r, $full)))], [20, 20]);
    $one = $set('cook_2[name]', "O'Neil", $set('cook_2[rate]', 250, $set('cook_2[hours]', 9, $sample)));
    check('editor: one cook\'s name, rate and hours', $r->vendor($one)['cooks'][1], ['name' => "O'Neil", 'rate' => 250, 'hours' => 9]);
    check('editor: the first cook is untouched', $r->vendor($one)['cooks'][0], ['name' => 'Ana', 'rate' => 300, 'hours' => 8]);
    // what the rest of the class expects of the state: the score, the ranking, letting a cook go, a night
    check('editor: the score and the ranking follow', [$r->score($more), $r->rankingColumns($more)], [5000 + 2400 + 4000 + 2880 + 2880 + 2940 + 8000 + 18000, ['cooks' => 4]]);
    check('editor: a cook added here can be let go', cooks($r, act($r, 'release', $more, null, ['item' => 'cook_4'])->self), ['Ana', 'Bo', 'Rosa']);
    $night = $r->nightly($more, new TickContext(random: new Dice([0.5, 800, 0.5, 800, 0.5, 800, 0.5, 800, 0, 0, 0, 0]), nightly: true));
    check('editor: a night works with the new cooks', [count($r->vendor($night->state)['cooks']), $r->vendor($night->state)['hires']], [4, 0]);

    // refusals: out of bounds, a bad name, a cook that is not there, a name the vendor does not have
    check('editor: values out of bounds are refused', [$unset('street', 100, $sample), $unset('street', -1, $sample), $unset('style', 0, $sample), $unset('style', 11, $sample),
        $unset('hires', 5, $sample), $unset('cooks', 21, $sample), $unset('cooks', -1, $sample), $unset('cook_1[rate]', 249, $sample), $unset('cook_1[rate]', 481, $sample),
        $unset('cook_1[hours]', 7, $sample), $unset('cook_1[hours]', 11, $sample)], array_fill(0, 11, 'bad_value'));
    check('editor: a bad name is refused', [$unset('cook_1[name]', 'R2D2', $sample), $unset('cook_1[name]', '', $sample), $unset('cook_1[name]', str_repeat('a', 25), $sample)], ['bad_value', 'bad_value', 'bad_value']);
    check('editor: a cook that is not there is refused', [$unset('cook_3[rate]', 300, $sample), $unset('cook_0[name]', 'Zed', $sample)], ['no_such_cook', 'no_such_cook']);
    check('editor: an unknown name is refused', [$unset('nonsense', 1, $sample), $unset('cook_1[colour]', 1, $sample), $unset('', 1, $sample)], ['unknown_field', 'unknown_field', 'unknown_field']);
}

// Its two themes and its pictures (RealmForge 0.4 and 0.5): every file there and within the engine's limits, and the
// Vendor page shows the cash and permits pictures beside their names
check('themes', themeProblems($r, "$dir/cornerkings/lang/en.php", 'lantern:humanist daylight:humanist / lantern'), []);
if (class_exists(\RealmForge\Core\Images::class) && method_exists($r, 'images')) {
    check('the pictures are all there, within the limits', \RealmForge\Core\Images::warnings('cornerkings', $r->images(), $dir), []);
    check('the pictures named', [$r->images()['logo'], $r->images()['banner'], $r->images()['favicon'], $r->images()['resources']],
        ['logo.webp', 'banner.webp', 'favicon.png', ['cash' => 'resource-cash.webp', 'permits' => 'resource-permits.webp']]);
    if (method_exists($view, 'useImages')) {
        $view->useImages(new \RealmForge\Core\Images($r->images(), 'cornerkings', null, 'Corner Kings', $dir));
        $pictured = $view->render('empire/show', $shown, null);
        check('the vendor page shows the cash and permits pictures', [str_contains($pictured, 'resource-cash.webp'), str_contains($pictured, 'resource-permits.webp')], [true, true]);
    }
}
array_map('unlink', ["$tmp/engine/en.php", "$tmp/cornerkings/en.php"]);
@rmdir("$tmp/engine");
@rmdir("$tmp/cornerkings");
@rmdir($tmp);

// Computer vendors (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and where
// the engine has the strategy, a vendor never plays what `never` rules out, rival actions always carry a target, and the
// same hints with `never` taken away do play those actions.
$cfg = Rulesets::load('cornerkings', $dir);
computerNameChecks($cfg);
check('computer hints: the diner and letting a cook go are never played; rival actions name a rival',
    [$cfg['computer']['actions']['dine'], $cfg['computer']['actions']['release'],
        array_map(static fn (string $a): ?string => $cfg['computer']['actions'][$a]['target'] ?? null, ['lookup', 'theft', 'poach', 'police', 'sabotage'])],
    [['never' => true], ['never' => true], array_fill(0, 5, 'rival')]);
if (computerEngine($r)) {
    $view = ['empire' => ['status' => Empire::ACTIVE, 'turns' => 540, 'resources' => ['cash' => 900000, 'permits' => 0],
        'meters' => [], 'protected_turns' => 0, 'score' => 100, 'population' => 0, 'units' => []]];
    // how often the engine's strategy plays each of the game's own actions: action => [times played, times with a target]
    $played = static fn (\RealmForge\Rulesets\RulesetInterface $rules): array => computerPlayed(
        new \RealmForge\Engine\Computer\EmpireStrategy($rules), $view, computerRivals([100, 100, 100]));
    $p = $played($r);
    check('the engine\'s own strategy, the fallback, never buys the diner or lets a cook go', [isset($p['dine']), isset($p['release'])], [false, false]);
    check('they buy style and play rival actions only with a rival to play them on',
        [isset($p['style']), array_sum(array_map(static fn (string $a): int => ($p[$a][0] ?? 0) - ($p[$a][1] ?? 0), ['lookup', 'theft', 'poach', 'police', 'sabotage'])),
            array_sum(array_map(static fn (string $a): int => $p[$a][1] ?? 0, ['lookup', 'theft', 'poach', 'police', 'sabotage'])) > 0],
        [true, 0, true]);
    // each of the two, given a worth instead of `never`, is played
    $without = static function (string $action) use ($cfg, $played): bool {
        $loose = $cfg;
        $loose['computer']['actions'][$action] = ['weight' => 10];
        return isset($played(new CornerKingsRuleset($loose))[$action]);
    };
    check('without the hints that rule them out they would be played', [$without('dine'), $without('release')], [true, true]);
}


// The vendor's own strategy class (src/CornerKingsStrategy.php, RealmForge 0.6): it plays every action of the game with
// judgment, in states built the way GET /api/v1/me shows them, and never the two that end or waste a game.
if (computerEngine($r)) {
    $strategy = new \RealmForge\Rulesets\Cornerkings\CornerKingsStrategy($r);
    check('computer strategy: the config names the class, and it is a strategy',
        [$cfg['computer']['strategy'], $strategy instanceof \RealmForge\Core\ComputerStrategy], ['CornerKingsStrategy', true]);
    // a cart as the game shows it: the view (cash, permits, the cooks column, the worth) and the empire's own state, `extra` (the
    // street of its stand and where it last stood, its style items, the day's hires and a cook for each of the cooks)
    $cart = static fn (int $cash = 1000, int $permits = 0, int $cooks = 0, int $street = 0, int $style = 1, int $hires = 0, ?int $worth = null,
        int $at = 1, array $view = []): array => computerExtra(['empire' => ['status' => Empire::ACTIVE, 'empire_id' => 1, 'turns' => 540,
        'resources' => ['cash' => $cash, 'permits' => $permits], 'ranking_columns' => ['cooks' => $cooks], 'score' => $worth ?? $cash + 3150 * $cooks,
        'meters' => [], 'protected_turns' => 0, 'population' => 0, 'units' => []]] + $view + ['modifiers' => ['totals' => []]],
        ['street' => $street, 'at' => max($at, $street), 'style' => $style, 'hires' => $hires, 'log' => [],
            'cooks' => array_fill(0, $cooks, ['name' => 'Rosa', 'rate' => 350, 'hours' => 9])]);
    // every move of the game's own actions over the personalities, difficulties and 15 seeds, at the steps given: a list of
    // runs, each a list of [action, params], with the rivals' scores given and their cooks (the rankings' column)
    $sweep = static fn (array $view, array $scores, array $steps = [0, 1, 2], array $personalities = ['builder', 'raider', 'trader', 'turtle'],
        array $refused = [], ?int $budget = null, array $cooks = []): array => computerSweep($strategy, $view,
        computerRivals($scores, columns: array_map(static fn (int $n): array => ['cooks' => $n], $cooks)), ['steps' => $steps,
        'personalities' => $personalities, 'refused' => $refused, 'budget' => $budget, 'acts' => true]);
    $count = 'computerCount';
    $values = static fn (array $runs, string $action, string $param): array => array_values(array_unique(array_map(static fn (array $m) => $m[1][$param] ?? null,
        computerMoves($runs, $action))));
    $each = static fn (array $runs, callable $test): bool => array_filter($runs, static fn (array $run): bool => !$test($run)) === [];
    $minutes = static fn (array $run): int => array_sum(array_map(static fn (array $m): int => (int)max($r->rulesetActions()[$m[0]]['turns']), $run));
    $busiest = static fn (array $runs, string $action): int => max(array_map(static fn (array $run): int => count(array_filter($run,
        static fn (array $m): bool => $m[0] === $action)), $runs));

    // a new vendor: the dearest stand that leaves the price of a few permits (3rd & Main of the thousand), then it hires; no permits without cooks
    $runs = $sweep($cart(), [500, 400]);
    $first = array_filter($runs, static fn (array $run): bool => ($run[0][0] ?? '') === 'stand');
    check('a new vendor sets up a stand at 3rd & Main first, and hires after it', [count($first) > 0, $values($first, 'stand', 'amount'),
        $each($first, static function (array $run): bool {
            $names = array_column($run, 0);
            return array_search('stand', $names, true) < array_search('hire', $names, true);
        })], [true, [3], true]);
    check('...and buys no permits before it has a cook', $count($runs, 'permits'), 0);
    check('a new vendor with 400 sets up the best street that leaves the price of the permits (2nd), one with 5,000 the 9th, and one with 20 none',
        [$values($sweep($cart(400), [500], [0]), 'stand', 'amount'), $values($sweep($cart(5000), [500], [0]), 'stand', 'amount'),
            $count($sweep($cart(20), [500]), 'stand')], [[2], [9], 0]);
    $broke = $sweep($cart(20), [500, 400]);
    check('a vendor that cannot pay for a stand neither hires, buys style, nor poaches: it has no stand',
        [$count($broke, 'hire'), $count($broke, 'style'), $count($broke, 'poach')], [0, 0, 0]);
    $blind = $cart(30000, 0, 4);
    unset($blind['_extra']);
    check('with no extra at all (a state it cannot read) a vendor with cooks and no street sets up a stand rather than failing',
        $count(computerSweep($strategy, $blind, computerRivals([500]), ['acts' => true]), 'stand') > 0, true);
    // a stand it has: it moves only up, only to a street it can pay and that pays, and never when it has all the cooks it may
    $up = $sweep($cart(4500, 7, 3, 5, worth: 60000), [30000], [0, 1, 2]);
    check('a vendor at 5th & Main with the cash for the 9th (4,860 less the 750 its stand sells back for) moves up to it',
        $values($up, 'stand', 'amount'), [9]);
    check('...but not for a street that is not worth the minutes (the 9th, one more street, for the 8th) or when the stand would cost over a twelfth of its worth',
        [$count($sweep($cart(3000, 7, 3, 8, worth: 60000), [30000]), 'stand'), $count($sweep($cart(900000, 7, 3, 5, worth: 3000), [30000]), 'stand')], [0, 0]);
    check('...nor down: at 60th & Main with little cash it keeps its stand, and with all twenty cooks it moves nowhere',
        [$count($sweep($cart(30000, 24, 3, 60, worth: 90000), [30000]), 'stand'), $count($sweep($cart(900000, 24, 20, 5, worth: 900000), [30000]), 'stand')], [0, 0]);
    check('...and a rich vendor moves to the dearest street (99th)', $values($sweep($cart(60000000, 7, 3, 5, worth: 60000000), [30000], [0]), 'stand', 'amount'), [99]);
    // after sabotage: the stand is gone (street 0), the cooks are not: it sets one up where it stood, or the best it can pay
    check('after a rival wrecks its stand it sets one up again where it stood (10th & Main), or the best it can pay',
        [$values($sweep($cart(30000, 10, 6, 0, worth: 40000, at: 10), [30000], [0]), 'stand', 'amount'),
            $values($sweep($cart(1000, 8, 4, 0, worth: 40000, at: 10), [30000], [0]), 'stand', 'amount')], [[10], [4]]);
    // permits: one for every cook and as many to spare as it may hire today
    $mid = $cart(30000, 2, 6, 7, worth: 25000);
    $runs = $sweep($mid, [30000, 20000], [0, 1, 2], ['builder', 'raider', 'trader', 'turtle'], [], null, [3, 5]);
    check('a vendor with 6 cooks and 2 permits buys 8 more, so each cook and four to spare are covered', $values($runs, 'permits', 'amount'), [8]);
    check('...buys style, hires and poaches', [$count($runs, 'style') > 0, $count($runs, 'hire') > 0, $count($runs, 'poach') > 0], [true, true, true]);
    check('a vendor with 3 cooks and 1 permit buys 6, and one that hired 3 today (one more may come) buys 4 for 3 cooks and 1 permit',
        [$values($sweep($cart(30000, 1, 3, 7), [30000]), 'permits', 'amount'), $values($sweep($cart(30000, 1, 3, 7, hires: 3), [30000]), 'permits', 'amount')], [[6], [3]]);
    check('permits that cover the cooks and a spare are not bought again', $count($sweep($cart(30000, 7, 3, 7), [30000]), 'permits'), 0);
    $full = $cart(30000, 24, 20, 7, worth: 90000);
    $runs = $sweep($full, [30000], [0, 1, 2], ['builder', 'raider', 'trader', 'turtle'], [], null, [4]);
    check('with twenty cooks it neither hires nor poaches', [$count($runs, 'hire'), $count($runs, 'poach')], [0, 0]);
    // poaching is hiring from a rival: played in the step with the hires, at the first step too, and not held back by the hires of the day
    $poaching = $cart(4611, 5, 3, 5, 1, 1, 18059);
    $runs = $sweep($poaching, [67280], [0], ['trader'], [], 540, [6]);
    check('a vendor with a stand, room and 540 minutes poaches in its first step, and still hires, within its minutes',
        [$each($runs, static fn (array $run): bool => ($run[0][0] ?? '') === 'poach'), $each($runs, static fn (array $run): bool => count(array_filter($run,
            static fn (array $m): bool => $m[0] === 'hire')) >= 4), $each($runs, static fn (array $run): bool => $minutes($run) <= 540), $busiest($runs, 'poach')], [true, true, true, 1]);
    check('...also when it has hired all four today, and not with a rival that has no cooks or with too few minutes for one',
        [$count($sweep($cart(4611, 5, 3, 5, 1, 4, 18059), [67280], [0], ['trader'], [], 540, [6]), 'poach') > 0,
            $count($sweep($poaching, [67280], [0], ['trader'], [], 540, [0]), 'poach'), $count($sweep($poaching, [67280], [0], ['trader'], [], 30, [6]), 'poach')], [true, 0, 0]);
    check('twenty cooks and ten permits: it buys the ten that are short', $values($sweep($cart(30000, 10, 20, 7), [30000]), 'permits', 'amount'), [10]);
    // hiring: only with hires left of the day, and as many tries as the cook's chance asks to fill them
    check('a vendor that has hired its four today hires no more, and one with three left tries less than one with four',
        [$count($sweep($cart(30000, 8, 4, 7, hires: 4), [30000]), 'hire'),
            $busiest($sweep($cart(30000, 8, 4, 7, hires: 3), [30000], [0], ['builder']), 'hire') < $busiest($sweep($cart(30000, 8, 4, 7), [30000], [0], ['builder']), 'hire')],
        [0, true]);
    check('a vendor with a stand hires in the evening', $count($sweep($cart(30000, 8, 4, 7), [30000], [0], ['builder']), 'hire') > 0, true);
    // style: the next item only when it can be paid, never once it has them all
    check('style: not with 7,999 (the second item is 8,000), yes with 8,000, none once it owns the last, none with no stand',
        [$count($sweep($cart(7999, 8, 4, 7), [30000], [0]), 'style'), $count($sweep($cart(8000, 8, 4, 7), [30000], [0]), 'style') > 0,
            $count($sweep($cart(900000, 8, 4, 7, style: 10), [30000], [0]), 'style'), $count($sweep($cart(30, 8, 4, 0), [30000], [0]), 'style')], [0, true, 0, 0]);
    check('...at most two items in a step, and the next one comes from what it owns (the third, not the second, with two owned and 18,000)',
        [$busiest($sweep($cart(900000, 8, 4, 7, worth: 1000), [30000], [0]), 'style'), $count($sweep($cart(17999, 8, 4, 7, style: 2, worth: 1000), [30000], [0]), 'style'),
            $count($sweep($cart(18000, 8, 4, 7, style: 2, worth: 1000), [30000], [0]), 'style') > 0], [2, 0, true]);
    // the round: the diner is never bought, whatever the vendor holds, and no cook is let go
    $runs = [];
    foreach ([[0, 0], [20, 24], [8, 12]] as [$cooks, $permits]) {
        array_push($runs, ...$sweep($cart(60000000, $permits, $cooks), [30000, 5000000], [0, 1, 2, 3], ['builder', 'raider', 'trader', 'turtle'], [], null, [3, 5]));
    }
    check('a rich vendor never buys the diner, which would end the round, and never lets a cook go',
        [$count($runs, 'dine'), $count($runs, 'release'), $count($runs, 'style') > 0, $count($runs, 'stand') > 0], [0, 0, true, true]);
    // rivals: read from the rankings (worth and cooks)
    $poor = $cart(300, 6, 4, 7, worth: 14000);
    $runs = $sweep($poor, [400000, 50000], [0, 1], ['raider'], [], null, [20, 3]);
    check('a raider with little to lose and a rich rival tries a pickpocket, a police tip and sabotage',
        [$count($runs, 'theft') > 0, $count($runs, 'police') > 0, $count($runs, 'sabotage') > 0], [true, true, true]);
    $runs = $sweep($poor, [70000, 40000], [1], ['raider'], [], null, [20, 0]);
    check('...picking the pocket of the rival with the most cash (worth less what its cooks ask: god 3 with 40,000, not 2 with 20 cooks)',
        $values($runs, 'theft', 'target'), [3]);
    check('...and sabotage and a bribe only of a rival that has cooks (a stand to wreck and a cook to close)',
        [array_values(array_unique(array_merge($values($runs, 'sabotage', 'target'), $values($runs, 'bribe', 'target'))))], [[2]]);
    $loaded = $cart(3000000, 6, 4, 7, worth: 3014000);
    check('a vendor with much to lose never picks a pocket (a thief caught loses all its cash)',
        $count($sweep($loaded, [400000, 50000], [0, 1], ['raider'], [], null, [20, 3]), 'theft'), 0);
    $bold = $cart(60000, 6, 4, 7, worth: 74000);
    $runs = $sweep($bold, [400000, 50000], [1], ['raider'], [], null, [12, 3]);
    $bribes = array_filter($runs, static fn (array $run): bool => in_array('bribe', array_column($run, 0), true));
    check('a vendor with cash to spare looks the rival with the most cooks up, then bribes the inspector against its last cook (the 12th)',
        [count($bribes) > 0, $each($bribes, static function (array $run): bool {
            $names = array_column($run, 0);
            $i = array_search('bribe', $names, true);
            return $names[$i - 1] === 'lookup' && $run[$i - 1][1]['target'] === $run[$i][1]['target'] && $run[$i][1]['target'] === 2
                && $run[$i][1]['item'] === 'cook_12';
        })], [true, true]);
    $runs = $sweep($mid, [400000, 50000], [0, 1, 2], ['builder'], [], null, [20, 3]);
    check('a builder poaches but never steals, tips the police, sabotages or bribes',
        [$count($runs, 'poach') > 0, $count($runs, 'theft') + $count($runs, 'police') + $count($runs, 'sabotage') + $count($runs, 'bribe')], [true, 0]);
    check('it poaches from a rival that has cooks, and from nobody that has none',
        [array_values(array_unique(array_column(array_column(computerMoves($sweep($mid, [400000, 50000], [0, 1, 2], ['builder'], [], null, [20, 0]), 'poach'), 1), 'target'))),
            $count($sweep($mid, [400000, 50000], [0, 1, 2], ['builder'], [], null, [0, 0]), 'poach')], [[2], 0]);
    // the evening has 540 minutes, and a session its share of them
    $runs = $sweep($mid, [400000, 50000], [0, 1, 2], ['builder', 'raider'], [], 100, [20, 3]);
    check('a session plays no more minutes than its budget', max(array_map($minutes, $runs)) <= 100, true);
    check('a move the game refused in the session is not tried again',
        $count($sweep($mid, [30000], [0, 1], ['builder'], [(new \RealmForge\Core\ComputerMove('act', ['action' => 'style']))->signature()]), 'style'), 0);
}

finish();
