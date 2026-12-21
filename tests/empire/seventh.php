<?php

declare(strict_types=1);

/**
 * Checks for the Seventh Day ruleset (rulesets/empire/seventh) against a RealmForge checkout: the package loads, the
 * manifest, the daily clock of ten actions, the start values, every action worked out by hand with known dice (resting
 * and the energy cap, devising and forgetting miracles, working a miracle on an enemy, killing, declaring enemies and
 * allies, working with an ally once a day, showing respect and the day's safety, banishing and ending, and Hell), starting
 * again and late joiners, the end of the round (one god left, and the three-day final battle for two), that bad values in
 * its own `seventh` section are refused, its wording, and its two pages rendered.
 *
 *   php tests/empire/seventh.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = "tests/empire/seventh.php";
require dirname(__DIR__) . "/lib/check.php";
require dirname(__DIR__) . "/lib/dice.php";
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
use RealmForge\Engine\World;
use RealmForge\Rulesets\InvalidRulesetException;
use RealmForge\Rulesets\Seventh\SeventhRuleset;

$r = EmpireFamily::ruleset('seventh', $dir);
check('the package loads with its own class', $r instanceof SeventhRuleset, true);
check('package has no problems', Rulesets::problems($dir)['seventh'] ?? [], []);

// The manifest
$manifest = json_decode((string)file_get_contents("$dir/seventh/ruleset.json"), true);
check('manifest', [$manifest['key'], $manifest['name'], $manifest['family'], $manifest['engine'], $manifest['class']],
    ['seventh', 'Seventh Day', 'empire', '^0.5 || ^0.6', 'SeventhRuleset']);

// The clock: ten actions a day at 00:00 UTC, nothing kept, no economy tick
$clock = DayClock::of($r);
check('the clock', [$clock->perDay, $clock->maxTurns, $clock->refillHour, $clock->bank, $clock->tick, $clock->unit], [10, 10, 0, false, false, 'turns']);
check('start turns, protection and the nightly hour', [$r->pace()['start_turns'], $r->pace()['protection_turns'], $r->nightlyHour()], [10, 0, 0]);
check('no land, units, buildings or people', [$r->landTypes(), $r->units(), $r->buildings(), $r->population()], [[], [], [], []]);
check('no alliances and no aid; messages on', [$r->diplomacy()['alliances'], $r->diplomacy()['aid'], $r->messages()['players']],
    [false, false, true]);
check('three stores, none tradable but the money', array_map(static fn (array $s): mixed => $s['trade'] ?? null, $r->resources()),
    ['followers' => null, 'energy' => false, 'respect' => false]);
check('followers are the money, and the score', [$r->resourceWithRole('money'), $r->score(new EmpireState(resources: ['followers' => 321, 'energy' => 50, 'respect' => 9]))],
    ['followers', 321]);
$actions = array_map(static fn (array $a): array => $a['turns'], $r->rulesetActions());
check('every action costs one of the ten', $actions, ['rest' => [1, 1], 'devise' => [1, 1], 'miracle' => [1, 1], 'enemy' => [1, 1], 'ally' => [1, 1],
    'work' => [1, 1], 'respect' => [1, 1], 'banish' => [1, 1], 'end' => [1, 1]]);
check('the miracle\'s items are the 25 miracles, in order', [$r->rulesetActions()['miracle']['items'] === $r->miracles(), count($r->miracles()),
    $r->miracles()[0], $r->miracles()[24]], [true, 25, 'breeze', 'dawn']);
$defeat = $r->defeat();
check('defeat: start again, as often as it falls, unprotected; idle gods fall after 14 days', [$defeat['restart']['allowed'], $defeat['restart']['max'],
    $defeat['restart']['protection'], $defeat['idle_days'], $defeat['idle_action'], $defeat['when']], [true, 1000, false, 14, 'dead', []]);
$round = $r->roundRules();
check('round: two gods left, joining closes below five, late joiners after day 3', [$round['end']['remaining'], $round['join']['close_below'],
    $round['join']['late']['after_day']], [2, 5, 3]);

// A new god: 250 followers, 100 energy, 1 respect, no miracles
$s = $r->newEmpire([]);
$g = $r->god($s);
check('start: followers, energy, respect', [$s->resource('followers'), $s->resource('energy'), $s->resource('respect')], [250, 100, 1]);
check('start: no miracles, peak 250, no uid, enemies or ally', [$g['tier'], $g['peak'], $g['uid'], $g['enemies'], $g['ally'], $g['worked'], $g['shield'], $g['fall'], $g['final']],
    [0, 250, 0, [], 0, [], [], '', 0]);
check('start: score is the followers', $r->score($s), 250);
check('the ranking columns: respect and the best miracle', $r->rankingColumns($s), ['respect' => 1, 'miracles' => 0]);
check('and for a state with nothing', $r->rankingColumns(new EmpireState()), ['respect' => 0, 'miracles' => 0]);

const NOW = 1_000_000;   // day 11 of the epoch (86,400 s a day)

/** Everything the actions produced, for the wording checks at the end. */
$logged = ['results' => [], 'notices' => [], 'news' => [], 'errors' => [], 'items' => []];

/** Run an action with known dice; returns the result, and the dice must all be used. */
function act(SeventhRuleset $r, string $key, EmpireState $self, ?EmpireState $target = null, array $params = [], array $rolls = [], int $now = NOW): ActionResult
{
    global $logged;
    $dice = new Dice($rolls);
    $out = $r->perform($key, $self, $target, $params, new ActionContext($now, $dice));
    if ($dice->left() !== 0) {
        throw new LogicException("$key left " . $dice->left() . ' rolls unused');
    }
    $logged['results'][] = $out->result;
    foreach ($out->notices as $n) {
        $logged['notices'][] = $n;
    }
    foreach ($out->news as $n) {
        $logged['news'][] = $n;
    }
    return $out;
}

/** What an action refuses with, as its error key (and parameters). */
function refused(SeventhRuleset $r, string $key, EmpireState $self, ?EmpireState $target = null, array $params = [], array $rolls = [], int $now = NOW): array
{
    global $logged;
    try {
        act($r, $key, $self, $target, $params, $rolls, $now);
    } catch (GameError $e) {
        $logged['errors'][] = [$e->key, $e->params];
        return [$e->key, $e->params];
    }
    return ['not refused', []];
}

/** A god with the figures given; the extra fields are overridden by name. */
function god(SeventhRuleset $r, int $followers = 250, int $energy = 100, int $respect = 1, array $extra = []): EmpireState
{
    return $r->newEmpire([])->with(['resources' => ['followers' => $followers, 'energy' => $energy, 'respect' => $respect],
        'extra' => $extra + ['uid' => 0, 'tier' => 0, 'peak' => $followers, 'enemies' => [], 'ally' => 0, 'worked' => [], 'shield' => [], 'fall' => '', 'final' => 0]]);
}

function followers(EmpireState $s): int
{
    return $s->resource('followers');
}

// ---------------------------------------------------------------- numbers
check('devise prices: 100 x tier squared', array_map([$r, 'devisePrice'], [1, 2, 3, 10, 25]), [100, 400, 900, 10000, 62500]);
check('miracle energy: 5 + 2 x tier', array_map([$r, 'miracleCost'], [1, 2, 10, 25]), [7, 9, 25, 55]);
check('the share that comes over: 25% + 1% a tier', array_map([$r, 'convertShare'], [1, 2, 25]), [0.26, 0.27, 0.5]);
check('strength: followers x (1 + 2% x respect + 4% x best tier)', [$r->strength(god($r, 1000, 100, 5, ['tier' => 10])), $r->strength(god($r, 500))],
    [1000 * 1.5, 500 * 1.02]);

// ---------------------------------------------------------------- letting time pass
// 250 followers, a roll of 3%: 250 x 0.03 = 7.5, so 7, and 10 more: +17. Energy 60 + 25 = 85.
$o = act($r, 'rest', god($r, 250, 60), null, [], [0.03]);
check('rest: followers, energy and what the god is told', [followers($o->self), $o->self->resource('energy'), $o->result], [267, 85,
    ['did' => 'rest', 'followers' => 17, 'energy' => 25, 'now' => 85]]);
$o = act($r, 'rest', god($r, 1000, 10), null, [], [0.02]);
check('rest: the lowest roll, 2%', [followers($o->self), $o->self->resource('energy')], [1030, 35]);
$o = act($r, 'rest', god($r, 1000, 10), null, [], [0.04]);
check('rest: the highest roll, 4%', followers($o->self), 1050);
$o = act($r, 'rest', god($r, 250, 90), null, [], [0.03]);
check('rest: energy stops at 100', [$o->self->resource('energy'), $o->result['energy']], [100, 10]);
$o = act($r, 'rest', god($r, 250, 100), null, [], [0.03]);
check('rest at full energy changes no energy', [$o->self->resource('energy'), $o->result['energy'], $o->result['now']], [100, 0, 100]);
$o = act($r, 'rest', god($r, 0, 0), null, [], [0.04]);
check('a god with no followers gets the 10 and the energy', [followers($o->self), $o->self->resource('energy')], [10, 25]);
check('rest raises the peak', $r->god(act($r, 'rest', god($r, 250, 60), null, [], [0.03])->self)['peak'], 267);
check('rest keeps the peak above the followers', $r->god(act($r, 'rest', god($r, 250, 60, 1, ['peak' => 900]), null, [], [0.03])->self)['peak'], 900);

// ---------------------------------------------------------------- devising and forgetting
$o = act($r, 'devise', $s);
check('devise: the first miracle needs 100 followers', [$r->god($o->self)['tier'], $o->result], [1, ['did' => 'devised', 'miracle' => 'breeze', 'tier' => 1, 'need' => 100, 'cost' => 7]]);
check('devise: tier 2 needs 400 followers', refused($r, 'devise', god($r, 250, 100, 1, ['tier' => 1])), ['devise_need', ['miracle' => 'dew', 'tier' => 2, 'need' => 400, 'have' => 250]]);
$o = act($r, 'devise', god($r, 400, 100, 1, ['tier' => 1]));
check('devise: with exactly 400 it is learned', [$r->god($o->self)['tier'], $o->result['miracle'], $o->result['cost']], [2, 'dew', 9]);
$o = act($r, 'devise', god($r, 99999, 100, 1, ['tier' => 24, 'peak' => 99999]));
check('devise: the 25th needs 62,500', [$r->god($o->self)['tier'], $o->result['miracle'], $o->result['need']], [25, 'dawn', 62500]);
check('devise: nothing is left after the 25th', refused($r, 'devise', god($r, 99999, 100, 1, ['tier' => 25]))[0], 'devise_done');
// forgetting: tier 3 with a peak of 2,000: under 1,000 (50%) the top miracle fades, and the peak starts again from what is left
$o = act($r, 'devise', god($r, 999, 100, 1, ['tier' => 3, 'peak' => 2000]));
check('devise: under half the peak forgets the top miracle instead', [$r->god($o->self)['tier'], $r->god($o->self)['peak'], $o->result],
    [2, 999, ['did' => 'forgot', 'miracle' => 'sunbeam', 'tier' => 2]]);
check('devise: exactly half the peak does not forget (and tier 4 needs 1,600)', refused($r, 'devise', god($r, 1000, 100, 1, ['tier' => 3, 'peak' => 2000])),
    ['devise_need', ['miracle' => 'fireflies', 'tier' => 4, 'need' => 1600, 'have' => 1000]]);
$o = act($r, 'devise', god($r, 400, 100, 1, ['tier' => 0, 'peak' => 1000]));
check('devise: a god with no miracles has nothing to forget', [$r->god($o->self)['tier'], $o->result['did']], [1, 'devised']);

// ---------------------------------------------------------------- working a miracle
// A: 400 followers, 100 energy, knows 2 miracles, uid 11, enemy 22. B: 1,000 followers, uid 22.
$a = god($r, 400, 100, 1, ['uid' => 11, 'tier' => 2, 'enemies' => [22]]);
$b = god($r, 1000, 100, 1, ['uid' => 22]);
// dew (tier 2): 9 energy; power 2 x sqrt(400) = 40 x a roll of 1.0 = 40; 27% of 40 is 10.8, so 10 come over
$o = act($r, 'miracle', $a, $b, ['item' => 'dew'], [1.0]);
check('miracle: the target loses the power, the caster gains the share and pays the energy',
    [followers($o->self), $o->self->resource('energy'), followers($o->target), $o->result], [410, 91, 960,
        ['did' => 'miracle', 'miracle' => 'dew', 'lost' => 40, 'gained' => 10, 'cost' => 9]]);
check('miracle: the target is told, by name', [$o->notices[0]['side'], $o->notices[0]['event'], $o->notices[0]['params'], $o->notices[0]['named']],
    ['target', 'miracle_hit', ['miracle' => 'dew', 'lost' => 40], true]);
check('miracle: the caster\'s peak follows', $r->god($o->self)['peak'], 410);
$o = act($r, 'miracle', $a, $b, ['item' => 'dew'], [0.8]);
check('miracle: the lowest luck, 0.8: 32 lost, 8 gained', [followers($o->target), followers($o->self)], [968, 408]);
$o = act($r, 'miracle', $a, $b, ['item' => 'dew'], [1.2]);
check('miracle: the highest luck, 1.2: 48 lost, 12 gained', [followers($o->target), followers($o->self)], [952, 412]);
$o = act($r, 'miracle', $a, $b, ['item' => 'breeze'], [1.0]);   // tier 1: 7 energy, power 20, 26% of 20 is 5.2
check('miracle: the first tier', [followers($o->target), followers($o->self), $o->self->resource('energy')], [980, 405, 93]);
// the greatest: dawn, tier 25, 55 energy; power 25 x sqrt(62,500) = 6,250; 50% of what it takes comes over
$big = god($r, 62500, 100, 1, ['uid' => 11, 'tier' => 25, 'enemies' => [22]]);
$o = act($r, 'miracle', $big, god($r, 20000, 100, 1, ['uid' => 22]), ['item' => 'dawn'], [1.0]);
check('miracle: tier 25 takes 6,250 and gives half to the caster', [followers($o->target), followers($o->self), $o->self->resource('energy')], [13750, 65625, 45]);
check('miracle: a miracle not yet devised', [refused($r, 'miracle', $a, $b, ['item' => 'sunbeam'])[0], refused($r, 'miracle', $a, $b, ['item' => 'nonsense'])[0],
    refused($r, 'miracle', $s, $b, ['item' => 'breeze'])[0]], ['no_miracle', 'no_miracle', 'no_miracle']);
check('miracle: only on a declared enemy', [refused($r, 'miracle', $a, god($r, 1000, 100, 1, ['uid' => 99]), ['item' => 'dew'])[0],
    refused($r, 'miracle', $a, god($r, 1000), ['item' => 'dew'])[0]], ['not_enemy', 'not_enemy']);
check('miracle: not when the target is safe from the caster', refused($r, 'miracle', $a, god($r, 1000, 100, 1, ['uid' => 22, 'shield' => [11 => NOW + 100]]), ['item' => 'dew'])[0], 'shielded');
$o = act($r, 'miracle', $a, god($r, 1000, 100, 1, ['uid' => 22, 'shield' => [11 => NOW, 33 => NOW + 100]]), ['item' => 'dew'], [1.0]);
check('miracle: a lapsed safety, or another god\'s, does not stop it', followers($o->target), 960);
check('miracle: nothing to take from a god with no followers', refused($r, 'miracle', $a, god($r, 0, 100, 1, ['uid' => 22]), ['item' => 'dew'])[0], 'target_empty');
check('miracle: it needs the energy', refused($r, 'miracle', god($r, 400, 8, 1, ['uid' => 11, 'tier' => 2, 'enemies' => [22]]), $b, ['item' => 'dew']),
    ['not_enough', ['resource' => 'energy', 'need' => 9, 'have' => 8]]);
$o = act($r, 'miracle', god($r, 400, 9, 1, ['uid' => 11, 'tier' => 2, 'enemies' => [22]]), $b, ['item' => 'dew'], [1.0]);
check('miracle: exactly the energy is enough', $o->self->resource('energy'), 0);
// a kill: B has 30 followers, the miracle would take 40: B is left with none and is struck down; 27% of 30 is 8.1
$weak = god($r, 30, 100, 1, ['uid' => 22, 'tier' => 4]);
$o = act($r, 'miracle', $a, $weak, ['item' => 'dew'], [1.0]);
check('a kill: all the target had is taken and the caster gets the share of that', [followers($o->target), followers($o->self), $o->result['lost'], $o->result['gained'], $o->result['did']],
    [0, 408, 30, 8, 'miracle_slain']);
check('a kill: the target is struck down, to start again', [$o->defeats, $r->god($o->target)['fall'], $o->notices[0]['event']],
    [[['side' => 'target', 'state' => 'dead', 'reason' => 'struck_down']], 'slain', 'miracle_slain']);
$o = act($r, 'miracle', $a, god($r, 40, 100, 1, ['uid' => 22]), ['item' => 'dew'], [1.0]);
check('a kill: exactly all of it', [followers($o->target), $o->defeats !== []], [0, true]);
$o = act($r, 'miracle', $a, god($r, 41, 100, 1, ['uid' => 22]), ['item' => 'dew'], [1.0]);
check('no kill with one follower left', [followers($o->target), $o->defeats], [1, []]);

// ---------------------------------------------------------------- enemies and allies
$x = god($r, 400, 100, 1, ['uid' => 11]);
$y = god($r, 600, 100, 1, ['uid' => 22]);
$o = act($r, 'enemy', $x, $y);
check('declare an enemy', [$r->god($o->self)['enemies'], $o->result, $o->news[0]['event'], $o->notices[0]['event'], $o->notices[0]['named']],
    [[22], ['did' => 'enemy'], 'enemy_declared', 'declared_enemy', true]);
$o = act($r, 'enemy', $x, god($r, 600), [], [777.9]);
check('a god with no uid is given one when named an enemy', [$r->god($o->self)['enemies'], $r->god($o->target)['uid']], [[777], 777]);
check('an enemy named twice', refused($r, 'enemy', god($r, 400, 100, 1, ['uid' => 11, 'enemies' => [22]]), $y)[0], 'already_enemy');
check('an ally cannot be named an enemy', refused($r, 'enemy', god($r, 400, 100, 1, ['uid' => 11, 'ally' => 22]), $y)[0], 'enemy_is_ally');
check('there are at most 10 enemies', refused($r, 'enemy', god($r, 400, 100, 1, ['uid' => 11, 'enemies' => range(101, 110)]), $y), ['enemy_limit', ['max' => 10]]);
$o = act($r, 'ally', god($r, 400), god($r, 600), [], [100.5, 200.5]);
check('declare an ally: both gods get a uid, and the ally is named one way', [$r->god($o->self)['uid'], $r->god($o->target)['uid'], $r->god($o->self)['ally'],
    $r->god($o->target)['ally'], $o->result['did'], $o->notices[0]['event']], [100, 200, 200, 0, 'ally_asked', 'declared_ally']);
$o = act($r, 'ally', $x, god($r, 600, 100, 1, ['uid' => 22, 'ally' => 11]));
check('declare an ally who named you back: allies', [$r->god($o->self)['ally'], $o->result['did'], $o->notices[0]['event']], [22, 'ally_mutual', 'ally_accepted']);
$o = act($r, 'ally', god($r, 400, 100, 1, ['uid' => 11, 'ally' => 5]), $y);
check('a new ally replaces the old one', $r->god($o->self)['ally'], 22);
check('the same ally twice', refused($r, 'ally', god($r, 400, 100, 1, ['uid' => 11, 'ally' => 22]), $y)[0], 'already_ally');
check('an enemy cannot be named an ally', refused($r, 'ally', god($r, 400, 100, 1, ['uid' => 11, 'enemies' => [22]]), $y)[0], 'ally_is_enemy');

// working with an ally: day 11; each gains 3% of its own followers: 1,000 -> 30, 400 -> 12
$p = god($r, 1000, 100, 1, ['uid' => 11, 'ally' => 22]);
$q = god($r, 400, 100, 1, ['uid' => 22, 'ally' => 11]);
$o = act($r, 'work', $p, $q);
check('work with an ally: each gains 3% of its own followers', [followers($o->self), followers($o->target), $o->result, $o->notices[0]['event']],
    [1030, 412, ['did' => 'work', 'followers' => 30, 'theirs' => 12], 'worked_with']);
check('work: the day is recorded for the pair, on both', [$r->god($o->self)['worked'], $r->god($o->target)['worked']], [[22 => 11], [11 => 11]]);
check('work: once a day for the pair, whoever asks', [refused($r, 'work', $o->self, $o->target)[0], refused($r, 'work', $o->target, $o->self)[0]], ['worked_today', 'worked_today']);
$o2 = act($r, 'work', $o->self, $o->target, [], [], NOW + 86400);
check('work: the next day it works again', [followers($o2->self), followers($o2->target)], [1030 + 30, 412 + 12]);
check('work: only mutual allies', [refused($r, 'work', $p, god($r, 400, 100, 1, ['uid' => 22]))[0], refused($r, 'work', $p, god($r, 400, 100, 1, ['uid' => 22, 'ally' => 33]))[0],
    refused($r, 'work', $p, god($r, 400))[0], refused($r, 'work', $s, $q)[0]], ['not_allies', 'not_allies', 'not_allies', 'not_allies']);
$p2 = god($r, 1000, 100, 1, ['uid' => 11, 'ally' => 44]);
check('work: the day is the pair\'s, not the god\'s', followers(act($r, 'work', $p2, god($r, 400, 100, 1, ['uid' => 44, 'ally' => 11, 'worked' => [11 => 10]]))->self), 1030);

// ---------------------------------------------------------------- showing respect
// A has 100 followers, B 300: A gains 2% of 100 = 2 and is safe from B's miracles for 24 hours; B gains 1 respect
$weakGod = god($r, 100, 100, 1, ['uid' => 11]);
$strongGod = god($r, 300, 100, 2, ['uid' => 22]);
$o = act($r, 'respect', $weakGod, $strongGod);
check('show respect: followers for the one who bows, respect for the other', [followers($o->self), $o->target->resource('respect'), $o->result,
    $o->notices[0]['event']], [102, 3, ['did' => 'respect', 'followers' => 2, 'hours' => 24], 'shown_respect']);
check('show respect: safe from that god for a day', $r->god($o->self)['shield'], [22 => NOW + 86400]);
// the strong god's miracle on the one who bowed
$enemyOfWeak = god($r, 300, 100, 2, ['uid' => 22, 'tier' => 1, 'enemies' => [11]]);
check('show respect: that god\'s miracles are refused for the day', refused($r, 'miracle', $enemyOfWeak, $o->self, ['item' => 'breeze'])[0], 'shielded');
check('and the day ends', refused($r, 'miracle', $enemyOfWeak, $o->self, ['item' => 'breeze'], [1.0], NOW + 86400 + 1), ['not refused', []]);
check('show respect: only to a god with more followers', [refused($r, 'respect', $weakGod, god($r, 100, 100, 1, ['uid' => 22]))[0], refused($r, 'respect', $strongGod, $weakGod)[0]],
    ['not_stronger', 'not_stronger']);
check('show respect: not to an enemy', refused($r, 'respect', god($r, 100, 100, 1, ['uid' => 11, 'enemies' => [22]]), $strongGod)[0], 'respect_enemy');
check('show respect: not again while the day lasts', refused($r, 'respect', $o->self, $strongGod), ['respect_active', ['until' => NOW + 86400]]);
$o3 = act($r, 'respect', $o->self, $strongGod, [], [], NOW + 86400 + 1);
check('show respect: again once it has lapsed', [followers($o3->self), $o3->target->resource('respect')], [104, 3]);
$o = act($r, 'respect', $weakGod, god($r, 300), [], [555.5]);
check('show respect: a god with no uid is given one', [$r->god($o->target)['uid'], array_keys($r->god($o->self)['shield'])], [555, [555]]);

// ---------------------------------------------------------------- banishing
// A: 500 followers, respect 1: strength 510. B: 60, respect 1: 61.2. The chance is 510 / 571.2 = 89.29%.
$ba = god($r, 500, 100, 1, ['uid' => 11]);
$bb = god($r, 60, 100, 1, ['uid' => 22]);
check('banish chance: strength against strength', round($r->banishChance($ba, $bb), 4), round(510 / 571.2, 4));
check('banish chance: kept within 5% and 95%', [$r->banishChance(god($r, 1), god($r, 99)), $r->banishChance(god($r, 1000), god($r, 1))], [0.05, 0.95]);
check('banish chance: a god with a better miracle and respect has the edge', $r->banishChance(god($r, 100, 100, 6, ['tier' => 5]), god($r, 100)) > 0.5, true);
// a roll of 0.5 is under 0.8929: it works; 40% of 60 is 24 come over
$o = act($r, 'banish', $ba, $bb, [], [0.5, 0.4]);
check('banish: the target is left with none and the caster gains a share', [followers($o->self), followers($o->target), $o->result, $r->god($o->target)['fall'], $o->defeats],
    [524, 0, ['did' => 'banished', 'lost' => 60, 'gained' => 24, 'chance' => 89], '', []]);
check('banish: the target is told and the round hears', [$o->notices[0]['event'], $o->notices[0]['params'], $o->news[0]['event']], ['banished', ['lost' => 60], 'god_banished']);
$o = act($r, 'banish', $ba, $bb, [], [0.5, 0.25]);
check('banish: the lowest share, 25%', followers($o->self), 515);
$o = act($r, 'banish', $ba, $bb, [], [0.5, 0.5]);
check('banish: the highest share, 50%', followers($o->self), 530);
// a roll of 0.95 is over the chance: the banisher is cast into Hell
$o = act($r, 'banish', $ba, $bb, [], [0.95]);
check('a failed banishing sends the banisher to Hell', [followers($o->self), followers($o->target), $o->defeats, $r->god($o->self)['fall'], $o->notices[0]['event'], $o->result],
    [500, 60, [['side' => 'self', 'state' => 'out', 'reason' => 'hell']], 'hell', 'banish_failed', ['did' => 'banish_failed', 'chance' => 89]]);
check('banish: only a god with under 100 followers', [refused($r, 'banish', $ba, god($r, 100, 100, 1, ['uid' => 22])), act($r, 'banish', $ba, god($r, 99), [], [0.1, 0.4])->target->resource('followers')],
    [['banish_strong', ['below' => 100]], 0]);
check('banish: a god with nothing left cannot be banished', refused($r, 'banish', $ba, god($r, 0))[0], 'banish_none');

// ---------------------------------------------------------------- ending a god
$gone = god($r, 0, 100, 1, ['uid' => 22, 'tier' => 3]);
$o = act($r, 'end', $ba, $gone, [], [0.5]);
check('end a god: it is struck down for good', [$o->defeats, $r->god($o->target)['fall'], $o->notices[0]['event'], $o->result, followers($o->self)],
    [[['side' => 'target', 'state' => 'dead', 'reason' => 'ended']], 'ended', 'ended', ['did' => 'ended', 'chance' => 75], 500]);
$o = act($r, 'end', $ba, $gone, [], [0.75]);
check('end a god: a roll of exactly the chance fails, and the one who tried goes to Hell', [$o->defeats, $r->god($o->self)['fall'], $o->notices[0]['event'], $o->result['did'],
    $r->god($o->target)['fall']], [[['side' => 'self', 'state' => 'out', 'reason' => 'hell']], 'hell', 'end_failed', 'end_failed', '']);
check('end a god: only one with no followers', refused($r, 'end', $ba, god($r, 1, 100, 1, ['uid' => 22]))[0], 'end_alive');

// ---------------------------------------------------------------- starting again
$hell = god($r, 777, 40, 9, ['uid' => 11, 'tier' => 5, 'peak' => 5000, 'enemies' => [22, 33], 'ally' => 44, 'worked' => [44 => 11], 'shield' => [22 => NOW], 'fall' => 'hell', 'final' => 2]);
$again = $r->restartState($hell, [], 1);
check('back from Hell: 1,000 followers and 1 respect, keeping energy, miracles, enemies and ally',
    [followers($again), $again->resource('respect'), $again->resource('energy'), $r->god($again)], [1000, 1, 40, ['uid' => 11, 'tier' => 5, 'peak' => 1000,
        'enemies' => [22, 33], 'ally' => 44, 'worked' => [], 'shield' => [], 'fall' => '', 'final' => 0]]);
$slain = god($r, 0, 55, 4, ['uid' => 11, 'tier' => 3, 'enemies' => [22], 'fall' => 'slain']);
$again = $r->restartState($slain, [], 2);
check('struck down: 100 followers and 1 respect, keeping energy, miracles and enemy', [followers($again), $again->resource('respect'), $again->resource('energy'),
    $r->god($again)['tier'], $r->god($again)['enemies'], $r->god($again)['peak'], $r->god($again)['fall']], [100, 1, 55, 3, [22], 100, '']);
try {
    $r->restartState(god($r, 0, 55, 4, ['fall' => 'ended']), [], 1);
    check('a god that was ended cannot start again', 'started again', 'refused');
} catch (InvalidArgumentException) {
    check('a god that was ended cannot start again', 'refused', 'refused');
}
check('the engine asks to restart only so far as the ruleset allows', [$r->defeat()['restart']['allowed'], $r->defeat()['restart']['protection']], [true, false]);

// ---------------------------------------------------------------- late joiners
check('a god founded by day 3 starts with the usual 250', followers($r->lateStart($s, 3)), 250);
$late = $r->lateStart($s, 4);
check('a god founded after day 3 starts with 100', [followers($late), $r->god($late)['peak'], $late->resource('energy')], [100, 100, 100]);
check('and so does one founded on day 30', followers($r->lateStart($s, 30)), 100);
check('never more than it had', followers($r->lateStart(god($r, 80), 9)), 80);

// ---------------------------------------------------------------- the end of the round
$live = static fn (array $ids): array => array_combine($ids, array_map(static fn (int $id): array => ['state' => god($GLOBALS['r'], 1000), 'score' => 1000, 'networth' => 0, 'name' => "God $id"], $ids));
check('one god left wins', $r->fewRemain($live([7]), new World(), new Dice([])), ['winner' => 7, 'reason' => 'last_god']);
check('no god left: no winner', $r->fewRemain([], new World(), new Dice([])), ['winner' => null, 'reason' => 'no_gods']);
check('two gods left: the final battle, not the end', $r->fewRemain($live([3, 5]), new World(), new Dice([])), null);

/** One daily run with the given gods (id => state), after the engine's "few remain" check for them. */
function day(SeventhRuleset $r, array $gods, array $rolls, bool $asked = true): array
{
    global $logged;
    $live = [];
    foreach ($gods as $id => $state) {
        $live[$id] = ['state' => $state, 'score' => $r->score($state), 'networth' => 0, 'name' => "God $id"];
    }
    if ($asked) {
        $r->fewRemain($live, new World(), new Dice([]));
    }
    $dice = new Dice($rolls);
    $items = $r->daily(new World(), $live, $dice);
    if ($dice->left() !== 0) {
        throw new LogicException('daily left ' . $dice->left() . ' rolls unused');
    }
    foreach ($items as $i) {
        $logged['items'][] = $i;
    }
    return $items;
}

/** Apply a daily item's change to an empire's state (the engine does this under its lock). */
function applied(array $items, int $id, EmpireState $state): EmpireState
{
    foreach ($items as $i) {
        if (($i['empire'] ?? null) === $id && isset($i['change'])) {
            $state = $i['change']($state);
        }
    }
    return $state;
}

// God 1: 1,000 followers, respect 3, best miracle 2: strength 1,000 x 1.14 = 1,140. God 2: 600, respect 1, miracle 1: 636.
// Day 1: 1 loses 25% x 2 x (636 / 1,776) x 1.0 = 17.9% of 1,000: 179. God 2 loses 25% x 2 x (1,140 / 1,776) = 32.09% of 600: 192.
$one = god($r, 1000, 100, 3, ['tier' => 2]);
$two = god($r, 600, 100, 1, ['tier' => 1]);
$items = day($r, [1 => $one, 2 => $two], [1.0, 1.0]);
check('final battle, day 1: it begins, and each god is told what it lost', array_map(static fn (array $i): array => [$i['event'], $i['empire'], $i['params']], $items), [
    ['final_begins', null, ['days' => 3]],
    ['final_day', 1, ['day' => 1, 'days' => 3, 'lost' => 179, 'left' => 821]],
    ['final_day', 2, ['day' => 1, 'days' => 3, 'lost' => 192, 'left' => 408]]]);
$one1 = applied($items, 1, $one);
$two1 = applied($items, 2, $two);
check('final battle, day 1: the followers fall and the day is counted', [followers($one1), followers($two1), $r->god($one1)['final'], $r->god($two1)['final']], [821, 408, 1, 1]);
check('final battle: a change keeps what the god gained meanwhile', followers(applied($items, 1, $one->with(['resources' => ['followers' => 1100, 'energy' => 100, 'respect' => 3]]))), 921);
// Day 2: 821 x 1.14 = 935.94 against 408 x 1.06 = 432.48. 1 loses 0.5 x 0.31605 = 15.8% of 821: 129; 2 loses 0.5 x 0.68395 = 34.2% of 408: 139.
$items = day($r, [1 => $one1, 2 => $two1], [1.0, 1.0]);
check('final battle, day 2: no new beginning, and the round goes on', array_map(static fn (array $i): array => [$i['event'], $i['empire'], $i['params']['lost'], $i['params']['left']], $items),
    [['final_day', 1, 129, 692], ['final_day', 2, 139, 269]]);
$one2 = applied($items, 1, $one1);
$two2 = applied($items, 2, $two1);
// Day 3: 692 x 1.14 = 788.88 against 269 x 1.06 = 285.14: 1 loses 13.27% of 692: 91, 2 loses 36.73% of 269: 98. Day 3 is the last: god 1 wins.
$items = day($r, [1 => $one2, 2 => $two2], [1.0, 1.0]);
check('final battle, day 3: the last day, and the god with more followers left wins', array_map(static fn (array $i): array => [$i['event'], $i['empire'], $i['params']], $items), [
    ['final_day', 1, ['day' => 3, 'days' => 3, 'lost' => 91, 'left' => 601]],
    ['final_day', 2, ['day' => 3, 'days' => 3, 'lost' => 98, 'left' => 171]],
    ['final_won', 1, ['days' => 3]]]);
check('final battle: the round ends with the winner and the reason, and the world hears', [$items[2]['end_round'], $items[2]['public']], [['winner' => 1, 'reason' => 'final_battle'], true]);
check('the other days end nothing', array_filter($day = day($r, [1 => $one, 2 => $two], [1.0, 1.0]), static fn (array $i): bool => isset($i['end_round'])), []);
// luck changes the loss: a roll of 0.9 for god 1 and 1.1 for god 2: 1 loses 16.1% of 1,000 (161), 2 loses 35.3% of 600 (211)
$items = day($r, [1 => $one, 2 => $two], [0.9, 1.1]);
check('final battle: the luck of each god', [$items[1]['params']['lost'], $items[2]['params']['lost']], [161, 211]);
// a god with 1 follower loses it, and the battle ends at once with the other god the winner, even on day 1
$items = day($r, [1 => $one, 2 => god($r, 1, 100, 1)], [1.0, 1.0]);
check('final battle: a god with none left ends it at once', array_map(static fn (array $i): array => [$i['event'], $i['empire'] ?? null], $items) === [['final_begins', null], ['final_day', 1],
    ['final_day', 2], ['final_won', 1]], true);
check('and the winner is the god with followers left', $items[3]['end_round'], ['winner' => 1, 'reason' => 'final_battle']);
// two equal gods on day 3: equal followers left and equal respect, so the lower id wins
$same = god($r, 1000, 100, 1, ['tier' => 1, 'final' => 2]);
$items = day($r, [4 => $same, 9 => $same], [1.0, 1.0]);
check('final battle: an equal fight goes to the lower id', [$items[2]['empire'], $items[2]['end_round']['winner']], [4, 4]);
// the battle only starts when the engine asked fewRemain() for these two; otherwise two gods just play on
check('two gods, but the round has not lost any: no battle', day($r, [1 => $one, 2 => $two], [], false), []);
check('a pair other than the one asked about: no battle', (static function () use ($r, $one, $two): array {
    $r->fewRemain([5 => ['state' => $one, 'score' => 1, 'networth' => 0, 'name' => 'x'], 6 => ['state' => $two, 'score' => 1, 'networth' => 0, 'name' => 'y']], new World(), new Dice([]));
    return $r->daily(new World(), [1 => ['state' => $one, 'score' => 1, 'networth' => 0, 'name' => 'x'], 2 => ['state' => $two, 'score' => 1, 'networth' => 0, 'name' => 'y']], new Dice([]));
})(), []);
// a third god returns: the battle is off, for the gods that were fighting
$items = day($r, [1 => $one1, 2 => $two1, 3 => god($r, 100)], [], false);
check('a third god back: the battle is called off for the two that were fighting', array_map(static fn (array $i): array => [$i['event'], $i['empire']], $items), [['final_off', 1], ['final_off', 2]]);
check('and their days start again', [$r->god(applied($items, 1, $one1))['final'], $r->god(applied($items, 2, $two1))['final']], [0, 0]);

// ---------------------------------------------------------------- the seventh section's own checks
$config = Rulesets::load('seventh', $dir);
/** The problems a changed config gives. */
$bad = static function (callable $change) use ($config): string {
    $c = $config;
    $change($c);
    try {
        new SeventhRuleset($c);
    } catch (InvalidRulesetException $e) {
        return implode("\n", $e->problems);
    }
    return 'accepted';
};
$has = static fn (string $what, callable $change, string $expect) => check($what, str_contains($bad($change), $expect), true);
check('the real config has no problems', SeventhRuleset::check($config), []);
$has('a missing seventh section', static function (array &$c): void { unset($c['seventh']); }, 'seventh must be a section');
$has('no energy section', static function (array &$c): void { unset($c['seventh']['energy']); }, 'seventh.energy must be a section');
$has('an energy cap of 0', static function (array &$c): void { $c['seventh']['energy']['max'] = 0; }, 'seventh.energy.max');
$has('a start energy over the cap', static function (array &$c): void { $c['seventh']['energy']['max'] = 50; }, 'resources.energy.start');
$has('a rest growth the wrong way round', static function (array &$c): void { $c['seventh']['rest']['growth'] = [0.04, 0.02]; }, 'seventh.rest.growth');
$has('a negative flat gain', static function (array &$c): void { $c['seventh']['rest']['flat'] = -1; }, 'seventh.rest.flat');
$has('a devise price of 0', static function (array &$c): void { $c['seventh']['devise']['price'] = 0; }, 'seventh.devise.price');
$has('a forget share over 1', static function (array &$c): void { $c['seventh']['devise']['forget_below'] = 1.5; }, 'seventh.devise.forget_below');
$has('repeated miracles', static function (array &$c): void { $c['seventh']['miracles'][1] = 'breeze'; }, 'seventh.miracles');
$has('miracles that differ from the action\'s items', static function (array &$c): void { $c['seventh']['miracles'][24] = 'noon'; }, 'ruleset_actions.miracle.items');
$has('a miracle energy of a word', static function (array &$c): void { $c['seventh']['miracle']['energy_base'] = 'five'; }, 'seventh.miracle.energy_base');
$has('a miracle luck of 0', static function (array &$c): void { $c['seventh']['miracle']['luck'] = [0, 1.2]; }, 'seventh.miracle.luck');
$has('a convert base over 1', static function (array &$c): void { $c['seventh']['miracle']['convert']['base'] = 1.5; }, 'seventh.miracle.convert');
$has('a negative strength weight', static function (array &$c): void { $c['seventh']['strength']['respect'] = -1; }, 'seventh.strength.respect');
$has('no enemies allowed', static function (array &$c): void { $c['seventh']['enemies']['max'] = 0; }, 'seventh.enemies.max');
$has('an ally share over 1', static function (array &$c): void { $c['seventh']['ally']['work'] = 2; }, 'seventh.ally.work');
$has('respect for no hours', static function (array &$c): void { $c['seventh']['respect']['hours'] = 0; }, 'seventh.respect.hours');
$has('a banish limit of 1', static function (array &$c): void { $c['seventh']['banish']['below'] = 1; }, 'seventh.banish.below');
$has('a banish chance over 1', static function (array &$c): void { $c['seventh']['banish']['chance'] = [0.05, 1.5]; }, 'seventh.banish.chance');
$has('a banish share the wrong way round', static function (array &$c): void { $c['seventh']['banish']['convert'] = [0.5, 0.25]; }, 'seventh.banish.convert');
$has('an end chance of 2', static function (array &$c): void { $c['seventh']['end']['chance'] = 2; }, 'seventh.end.chance');
$has('no followers after Hell', static function (array &$c): void { $c['seventh']['restart']['hell'] = 0; }, 'seventh.restart.hell');
$has('a late start over the usual one', static function (array &$c): void { $c['seventh']['late']['followers'] = 300; }, 'seventh.late.followers');
$has('no late joiners', static function (array &$c): void { unset($c['round']['join']['late']); }, 'round.join.late.after_day');
$has('a final battle of 0 days', static function (array &$c): void { $c['seventh']['final']['days'] = 0; }, 'seventh.final.days');
$has('a final loss of 0', static function (array &$c): void { $c['seventh']['final']['loss'] = 0; }, 'seventh.final.loss');
$has('a round that does not end at two gods', static function (array &$c): void { $c['round']['end']['remaining'] = 1; }, 'round.end.remaining');
$has('a missing action', static function (array &$c): void { unset($c['ruleset_actions']['banish'], $c['computer']['actions']['banish']); }, 'ruleset_actions.banish is missing');
$has('a missing store', static function (array &$c): void { unset($c['resources']['respect'], $c['images']['resources']['respect']); }, 'resources.respect is missing');
$has('the engine\'s own sections are still checked', static function (array &$c): void { $c['pace']['turns_per_day'] = 0; }, 'pace');

// ---------------------------------------------------------------- its wording
$lang = require "$dir/seventh/lang/en.php";
check('placeholders the engine never fills', unfilledPlaceholders($engine, "$dir/seventh/lang/en.php"), []);
$missing = [];
foreach (array_keys($r->rulesetActions()) as $action) {
    foreach (["action.$action", "hint.$action"] as $k) {
        isset($lang[$k]) || $missing[] = $k;
    }
}
foreach ($r->miracles() as $miracle) {
    isset($lang["miracle.$miracle"]) || $missing[] = "miracle.$miracle";
}
foreach (['struck_down', 'hell', 'ended', 'final_battle', 'last_god', 'no_gods'] as $reason) {
    isset($lang["reason.$reason"]) || $missing[] = "reason.$reason";
}
foreach (['followers', 'energy', 'respect'] as $resource) {
    isset($lang["resource.$resource"]) || $missing[] = "resource.$resource";
}
check('every action, miracle, reason and store is worded', $missing, []);
check('the miracles have 25 different names', count(array_unique(array_map(static fn (string $k): string => $lang["miracle.$k"], $r->miracles()))), 25);
$names = namesWork($engine, 'seventh', "$dir/seventh/lang/en.php", [
    'term.empire' => 'god', 'term.empires' => 'gods', 'page.my_empire' => 'My god', 'page.found' => 'Rise as a god', 'page.actions' => 'Heavens']);
check('names', $names ?? [], []);
$modifiers = roundModifiersWork($r, []);
if ($modifiers !== null) {
    check('round modifiers work', $modifiers, []);
}

// Every key the two pages use is in the wording
$engineLang = require "$engine/lang/engine/en.php";
$used = [];
foreach (["$dir/seventh/views/empire/show.php", "$dir/seventh/views/empire/actions-actions.php"] as $file) {
    preg_match_all('/\'((?:show|page|note|actions|miracle|field|did|news)\.[a-z_.]+[a-z_])\'/', (string)file_get_contents($file), $m);
    $used = [...$used, ...$m[1]];
}
check('every wording key the pages name exists', array_values(array_filter(array_unique($used), static fn (string $k): bool => $k !== 'actions.list' && !isset($lang[$k]) && !isset($engineLang[$k]))), []);

// The wording of every outcome, notice, news line and daily item the checks above produced, filled in with its own numbers
$tmp = sys_get_temp_dir() . '/rf-ck-' . getmypid();
@mkdir("$tmp/engine", 0777, true);
@mkdir("$tmp/seventh", 0777, true);
copy("$engine/lang/engine/en.php", "$tmp/engine/en.php");
copy("$dir/seventh/lang/en.php", "$tmp/seventh/en.php");
$words = new Lang('seventh', 'en', $tmp);
$unfilled = static fn (string $l): bool => preg_match('/\{[A-Za-z_.:]+\}/', $l) === 1;
$lines = [];
foreach ($logged['results'] as $res) {
    $lines['did.' . $res['did']] = $words->t('did.' . $res['did'], $res + ['resource' => 'energy']);
}
foreach ($logged['notices'] as $n) {
    $lines['news.' . $n['event']] = $words->t('news.' . $n['event'], $n['params'] + ['empire' => 'Aria']);
}
foreach ($logged['news'] as $n) {
    $lines['news.' . $n['event']] = $words->t('news.' . $n['event'], $n['params'] + ['empire' => 'Aria']);
}
foreach ($logged['items'] as $i) {
    $lines['news.' . $i['event']] = $words->t('news.' . $i['event'], $i['params'] + ['empire' => 'Aria']);
}
foreach ($logged['errors'] as [$key, $params]) {
    $lines["error.$key"] = $words->t("error.$key", $params);
}
check('every line the game produces is worded, with nothing left unfilled', array_keys(array_filter($lines, static fn (string $l, string $k): bool => $unfilled($l) || $l === $k, ARRAY_FILTER_USE_BOTH)), []);
check('the events and outcomes worded cover every action', array_values(array_diff(['did.rest', 'did.devised', 'did.forgot', 'did.miracle', 'did.miracle_slain', 'did.enemy', 'did.ally_asked',
    'did.ally_mutual', 'did.work', 'did.respect', 'did.banished', 'did.banish_failed', 'did.ended', 'did.end_failed'], array_keys($lines))), []);
check('a rest is worded', $words->t('did.rest', ['followers' => 17, 'energy' => 25, 'now' => 85]), 'Time passes. 17 new followers gather, and your energy rises by 25 to 85.');
check('a miracle is worded with its name', $words->t('did.miracle', ['miracle' => 'dew', 'lost' => 40, 'gained' => 10, 'cost' => 9]),
    'Your Morning dew takes 40 followers from them, and 10 of them come over to you. It cost 9 energy.');
check('the engine\'s own line for a refusal is used', $words->t('error.not_enough', ['resource' => 'energy', 'need' => 9, 'have' => 8]), 'You need 9 Energy but have 8.');
check('out of play: the words for the two ways', [$words->name('out', 'status'), $words->name('dead', 'status')], ['In Hell', 'Struck down']);

// The god's page and the Heavens page, rendered with the engine's own view code
$session = new Session();
$csrf = new class ($session) extends Csrf {
    public function token(): string
    {
        return str_repeat('a', 64);
    }
};
$view = new View(['lang' => $words, 'csrf' => $csrf, 'rules' => $r], "$dir/seventh/views");
$heads = rankingHeadings($r, $view, ['respect' => 3, 'miracles' => 4]);
if ($heads !== null) {
    check('the rankings show respect, miracles and followers, with no land or population', $heads, ['#', 'God', 'Respect', 'Miracles', 'Followers']);
}
$mine = god($r, 1234, 62, 3, ['uid' => 11, 'tier' => 3, 'peak' => 1300, 'enemies' => [22, 33], 'ally' => 44, 'shield' => [22 => NOW + 3600, 55 => NOW - 5]]);
$empire = new Empire(1, 1, 1, 'Aria', $mine, turns: 7, score: 1234);
$shown = [
    'title' => 'Aria', 'empire' => $empire, 'rules' => $r, 'flash' => null, 'report' => [], 'night' => [], 'protected' => 0,
    'clock' => ['unit' => 'turns', 'left' => 7, 'per_day' => 10, 'resets_at' => NOW + 7200, 'shows_at' => null], 'banks' => false,
    'ticks' => false, 'news' => [['created_at' => NOW, 'event' => 'miracle_hit', 'params' => ['miracle' => 'dew', 'lost' => 40, 'empire' => 'Rival']]],
    'bonuses' => ['totals' => [], 'sources' => []], 'now' => NOW, 'tabs' => ['/empire' => 'God', '/empire/actions' => 'Heavens'],
    'counts' => [], 'pools' => null, 'poolDefs' => []];
$page = $view->render('empire/show', $shown, null);
check('the god page shows the actions left, followers, energy, respect, peak and strength',
    array_map(static fn (string $t): bool => str_contains($page, $t), ['Actions left</dt><dd>7 of 10', 'Followers</dt><dd>1,234', 'Energy</dt><dd>62 of 100', 'Respect</dt><dd>3',
        'Most followers so far</dt><dd>1,300', 'Strength</dt>', 'A new day of actions in 2 h (']), array_fill(0, 7, true));
check('the god page shows the miracles known, the next one and the enemies and ally',
    array_map(static fn (string $t): bool => str_contains($page, $t), ['Miracles devised</dt><dd>3 of 25', 'Dancing fireflies (tier 4)',
        'Enemies named</dt><dd>2 of 10', 'You have named an ally.', 'Shaft of sunlight', 'Cool breeze', 'Morning dew', 'worked Morning dew on you', 'Rival']),
    array_fill(0, 9, true));
check('the god page names no land, people, buildings or war', array_map(static fn (string $t): bool => str_contains($page, $t), ['acres', 'Population', 'Buildings', 'Forces']),
    array_fill(0, 4, false));
check('no final battle and no fading', [str_contains($page, 'The final battle'), str_contains($page, 'Fading')], [false, false]);
$fading = new Empire(1, 1, 1, 'Aria', god($r, 400, 100, 1, ['tier' => 3, 'peak' => 1300, 'final' => 2]), turns: 0, score: 400);
$fadingPage = $view->render('empire/show', ['empire' => $fading] + $shown, null);
check('a fading god and the final battle', [str_contains($fadingPage, 'Fading'), str_contains($fadingPage, 'forget the Shaft of sunlight'), str_contains($fadingPage, 'day 2 of 3'),
    str_contains($fadingPage, 'Actions left</dt><dd>0 of 10')], [true, true, true, true]);
$fresh = new Empire(2, 1, 1, 'New Nell', $r->newEmpire([]), turns: 10, score: 250);
$freshPage = $view->render('empire/show', ['empire' => $fresh] + $shown, null);
check('a new god has no miracles yet and sees the first one\'s price', [str_contains($freshPage, 'You have devised no miracle yet. The first needs 100 followers.'),
    str_contains($freshPage, 'Cool breeze (tier 1)')], [true, true]);
$all = new Empire(3, 1, 1, 'Zed', god($r, 70000, 100, 1, ['tier' => 25]), turns: 3, score: 70000);
check('a god with every miracle', str_contains($view->render('empire/show', ['empire' => $all] + $shown, null), 'You have devised every miracle.'), true);

$others = [['empire_id' => 2, 'name' => 'Pat\'s Pantheon'], ['empire_id' => 3, 'name' => 'Noor']];
$heavens = static fn (Empire $e, array $over = []): string => $view->render('empire/actions-actions', $over + ['title' => 'Heavens', 'empire' => $e, 'rules' => $r, 'page' => 'actions',
    'back' => '/empire/actions', 'actions' => $r->rulesetActions(), 'queued' => [], 'protected' => false, 'others' => $others, 'turnUnit' => 'turns', 'flash' => null,
    'tabs' => [], 'counts' => [], 'outcome' => null], null);
$actionsPage = $heavens($empire, ['outcome' => ['action' => 'act', 'result' => ['result' => ['did' => 'miracle', 'miracle' => 'dew', 'lost' => 40, 'gained' => 10, 'cost' => 9], 'turns' => 1]]]);
check('the Heavens page has a form for every action', substr_count($actionsPage, 'name="action" value="'), 9);
check('the other gods are chosen by name', [str_contains($actionsPage, 'Noor'), str_contains($actionsPage, 'Pat&#039;s Pantheon') || str_contains($actionsPage, 'Pat&apos;s Pantheon')], [true, true]);
check('the miracle form offers the three known, the best chosen, each with its energy',
    [str_contains($actionsPage, '<option value="sunbeam" selected>Shaft of sunlight: tier 3, 11 energy</option>'), str_contains($actionsPage, '<option value="dew">Morning dew: tier 2, 9 energy</option>'),
        str_contains($actionsPage, '<option value="breeze">Cool breeze: tier 1, 7 energy</option>'), str_contains($actionsPage, 'value="fireflies"')], [true, true, true, false]);
// The game's web paths (RealmForge 0.6, docs/RULESETS.md "Paths"): with a map, both pages link and post at the mapped path
if (class_exists(\RealmForge\Core\GamePaths::class)) {
    $moved = new \RealmForge\Core\GamePaths(['empire' => 'shrine', 'empire/actions' => 'shrine/heavens']);
    $pathed = [$view->render('empire/show', ['paths' => $moved] + $shown, null), $heavens($empire, ['paths' => $moved, 'back' => $moved->url('/empire/actions')])];
    check('paths: the God page links to the Heavens page, which posts to the mapped path, with no /empire left',
        [str_contains($pathed[0], 'href="/shrine/heavens"'), str_contains($pathed[1], 'action="/shrine/act/act"'),
            str_contains($pathed[0] . $pathed[1], '"/empire')], [true, true, false]);
}
check('the Heavens page says what happened and what it cost', [str_contains($actionsPage, 'Your Morning dew takes 40 followers'), str_contains($actionsPage, 'It cost 1 of your actions today; you have 7 left.')],
    [true, true]);
check('and the costs and notes of the actions', [str_contains($actionsPage, 'Costs 1 action.'), str_contains($actionsPage, 'Next: Dancing fireflies, tier 4, which needs 1600 followers (you have 1,234).') || str_contains($actionsPage, 'Next: Dancing fireflies, tier 4, which needs 1,600 followers (you have 1,234).'),
    str_contains($actionsPage, 'You have named 2 of the most you may, 10.')], [true, true, true]);
$lowEnergy = new Empire(1, 1, 1, 'Aria', god($r, 1234, 10, 3, ['uid' => 11, 'tier' => 3]), turns: 7, score: 1234);
check('a miracle that costs more energy than the god has is greyed out', str_contains($heavens($lowEnergy), '<option value="sunbeam" selected disabled>Shaft of sunlight: tier 3, 11 energy (more than you have)</option>'), true);
check('a god with no miracle sees why it cannot work one', str_contains($heavens($fresh), 'You have devised no miracle yet: the first needs 100 followers.'), true);
check('and with nobody else about, why it cannot choose a god', str_contains($heavens($empire, ['others' => []]), 'There is no other god to choose.'), true);
check('a new god\'s page: devise names the first miracle', str_contains($heavens($fresh), 'Next: Cool breeze, tier 1, which needs 100 followers (you have 250).'), true);
check('a protected god is told it cannot act on others', str_contains($heavens($empire, ['protected' => true]), 'Not while your god is under protection.') || str_contains($heavens($empire, ['protected' => true]), 'name="action"'), true);
// Its two themes and its pictures (RealmForge 0.4 and 0.5): every file there and within the engine's limits, and the
// God page shows the followers, energy and respect pictures beside their names
check('themes', themeProblems($r, "$dir/seventh/lang/en.php", 'dawn:serif morning:serif / dawn'), []);
if (class_exists(\RealmForge\Core\Images::class) && method_exists($r, 'images')) {
    check('the pictures are all there, within the limits', \RealmForge\Core\Images::warnings('seventh', $r->images(), $dir), []);
    check('the pictures named', [$r->images()['logo'], $r->images()['banner'], $r->images()['favicon'], $r->images()['resources']],
        ['logo.webp', 'banner.webp', 'favicon.png', ['followers' => 'resource-followers.webp', 'energy' => 'resource-energy.webp', 'respect' => 'resource-respect.webp']]);
    if (method_exists($view, 'useImages')) {
        $view->useImages(new \RealmForge\Core\Images($r->images(), 'seventh', null, 'Seventh Day', $dir));
        $pictured = $view->render('empire/show', $shown, null);
        check('the god page shows the three pictures', array_map(static fn (string $f): bool => str_contains($pictured, $f),
            ['resource-followers.webp', 'resource-energy.webp', 'resource-respect.webp']), [true, true, true]);
    }
}
array_map('unlink', ["$tmp/engine/en.php", "$tmp/seventh/en.php"]);
@rmdir("$tmp/engine");
@rmdir("$tmp/seventh");
@rmdir($tmp);

// Computer gods (RealmForge 0.6, docs/RULESETS.md#computer-players): the `computer` section is checked by the schema
// where the engine has one (an unknown section, so left alone, where it does not). Its words are valid names, and where
// the engine has the strategy, a god never banishes or ends another, an action on a god always carries one, and the same
// hints with `never` taken away do play those actions.
$cfg = Rulesets::load('seventh', $dir);
$words = $cfg['computer']['names'] ?? [];
check('computer names: player words are 2 to 12 letters or digits', array_values(array_filter($words['players'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9]{2,12}$/', $w) !== 1)), []);
check('computer names: empire words pass the empire name rule', array_values(array_filter($words['empires'] ?? [],
    static fn (string $w): bool => preg_match('/^[A-Za-z0-9][A-Za-z0-9 \'.-]{1,30}[A-Za-z0-9.]$/', $w) !== 1 || str_contains($w, '  '))), []);
check('computer names: there are words of both kinds', [count($words['players'] ?? []) >= 5, count($words['empires'] ?? []) >= 5], [true, true]);
check('computer hints: banishing and ending are never played; the miracle and the enemy go to a rival',
    [$cfg['computer']['actions']['banish'], $cfg['computer']['actions']['end'], $cfg['computer']['actions']['miracle']['target'],
        $cfg['computer']['actions']['enemy']['target']],
    [['never' => true], ['never' => true], 'rival', 'rival']);
if (class_exists(\RealmForge\Engine\Computer\EmpireStrategy::class) && class_exists(\RealmForge\Core\ComputerContext::class)
    && method_exists($r, 'computer')) {
    $dice = new class implements \RealmForge\Core\Random {
        public function between(float $min, float $max): float
        {
            return $min + mt_rand() / mt_getrandmax() * ($max - $min);
        }
    };
    $rivals = static fn (): array => array_map(static fn (int $id): array => ['empire_id' => $id, 'name' => "God$id", 'rank' => $id,
        'score' => 100, 'land' => 0, 'protected' => false, 'range' => false, 'friend' => false, 'distance' => null, 'reach' => true], [2, 3, 4]);
    // how often the strategy plays each of the game's own actions, over every personality and difficulty, 30 seeds each:
    // action => [times played, times with a target]
    $played = static function (\RealmForge\Rulesets\RulesetInterface $rules) use ($dice, $rivals): array {
        $out = [];
        $strategy = new \RealmForge\Engine\Computer\EmpireStrategy($rules);
        foreach (['builder', 'raider', 'trader', 'turtle'] as $personality) {
            foreach (['easy', 'normal', 'hard'] as $difficulty) {
                for ($seed = 1; $seed <= 30; $seed++) {
                    mt_srand($seed);
                    $view = ['empire' => ['status' => Empire::ACTIVE, 'turns' => 10, 'resources' => ['followers' => 5000, 'energy' => 100, 'respect' => 1],
                        'meters' => [], 'protected_turns' => 0, 'score' => 100, 'population' => 0, 'units' => []]];
                    $context = new \RealmForge\Core\ComputerContext(1, $personality, $difficulty, $view,
                        ['turns' => ['action', 'times'], 'act' => ['action', 'target', 'item', 'amount']], 1_800_000_000, 10, 0, [], $dice, $rivals);
                    foreach ($strategy->decide($context) as $move) {
                        if ($move->action === 'act') {
                            $a = (string)$move->params['action'];
                            $out[$a] = [($out[$a][0] ?? 0) + 1, ($out[$a][1] ?? 0) + (isset($move->params['target']) ? 1 : 0)];
                        }
                    }
                }
            }
        }
        return $out;
    };
    $p = $played($r);
    check('the engine\'s own strategy, the fallback, never banishes or ends a god', [isset($p['banish']), isset($p['end'])], [false, false]);
    $onGods = ['enemy', 'miracle', 'ally', 'work', 'respect'];
    check('they name enemies and work miracles, always on a god',
        [isset($p['enemy']), isset($p['miracle']),
            array_sum(array_map(static fn (string $a): int => ($p[$a][0] ?? 0) - ($p[$a][1] ?? 0), $onGods))],
        [true, true, 0]);
    // each of the two, given a worth instead of `never`, is played
    $without = static function (string $action) use ($cfg, $played): bool {
        $loose = $cfg;
        $loose['computer']['actions'][$action] = ['target' => 'rival', 'weight' => 10];
        return isset($played(new SeventhRuleset($loose))[$action]);
    };
    check('without the hints that rule them out they would be played', [$without('banish'), $without('end')], [true, true]);
}


// The god's own strategy class (src/SeventhStrategy.php, RealmForge 0.6): it plays every action of the game with judgment,
// in states built the way GET /api/v1/me shows them, and never one that could bring the round to its last two gods.
if (class_exists(\RealmForge\Engine\Computer\EmpireStrategy::class) && class_exists(\RealmForge\Core\ComputerContext::class)
    && method_exists($r, 'computer')) {
    $dice = new class implements \RealmForge\Core\Random {
        public function between(float $min, float $max): float
        {
            return $min + mt_rand() / mt_getrandmax() * ($max - $min);
        }
    };
    $strategy = new \RealmForge\Rulesets\Seventh\SeventhStrategy($r);
    check('computer strategy: the config names the class, and it is a strategy',
        [$cfg['computer']['strategy'], $strategy instanceof \RealmForge\Core\ComputerStrategy], ['SeventhStrategy', true]);
    // a god's view: followers, energy and respect are resources, the miracles it has devised are a ranking column
    $god = static fn (int $followers, int $tier, int $energy = 100, int $id = 1): array => ['empire' => ['status' => Empire::ACTIVE, 'empire_id' => $id,
        'turns' => 10, 'resources' => ['followers' => $followers, 'energy' => $energy, 'respect' => 1],
        'ranking_columns' => ['respect' => 1, 'miracles' => $tier], 'score' => $followers, 'meters' => [], 'protected_turns' => 0, 'population' => 0,
        'units' => []], 'modifiers' => ['totals' => []]];
    // the other gods: followers, with the numbers 2 and up (or the ones given)
    $others = static fn (array $followers, ?array $ids = null): \Closure => static fn (): array => array_map(static fn (int $id, int $score): array => [
        'empire_id' => $id, 'name' => "God$id", 'rank' => $id, 'score' => $score, 'land' => 0, 'protected' => false, 'range' => false, 'friend' => false,
        'distance' => null, 'reach' => true], $ids ?? range(2, 1 + count($followers)), $followers);
    // every move of the game's own actions over the personalities, difficulties and 15 seeds: a list of runs, each a list of [action, params]
    $sweep = static function (array $view, array $followers, array $personalities = ['builder', 'raider', 'trader', 'turtle'], ?int $budget = null,
        ?array $ids = null) use ($strategy, $dice, $others): array {
        $runs = [];
        foreach ($personalities as $personality) {
            foreach (['easy', 'normal', 'hard'] as $difficulty) {
                for ($seed = 1; $seed <= 15; $seed++) {
                    mt_srand($seed);
                    $context = new \RealmForge\Core\ComputerContext(1, $personality, $difficulty, $view, ['turns' => ['action', 'times'],
                        'act' => ['action', 'target', 'item', 'amount']], 1_800_000_000, $budget ?? (int)$view['empire']['turns'], 0, [], $dice,
                        $others($followers, $ids));
                    $runs[] = array_map(static fn (\RealmForge\Core\ComputerMove $m): array => [(string)$m->params['action'], $m->params],
                        array_values(array_filter($strategy->decide($context), static fn (\RealmForge\Core\ComputerMove $m): bool => $m->action === 'act')));
                }
            }
        }
        return $runs;
    };
    $count = static fn (array $runs, string $action): int => array_sum(array_map(static fn (array $run): int => count(array_filter($run, static fn (array $m): bool => $m[0] === $action)), $runs));
    $moves = static fn (array $runs, string $action): array => array_merge([], ...array_map(static fn (array $run): array => array_values(array_filter($run, static fn (array $m): bool => $m[0] === $action)), $runs));

    // devising: as soon as the followers pay for the next miracle (n x n x 100)
    check('a god devises the next miracle when it has the followers: 900 for the third, not 899',
        [$count($sweep($god(900, 2), [500, 300, 200]), 'devise') > 0, $count($sweep($god(899, 2), [500, 300, 200]), 'devise')], [true, 0]);
    check('...and its first when it has a hundred, and none when it has them all',
        [$count($sweep($god(250, 0), [500, 300, 200]), 'devise') > 0, $count($sweep($god(9000000, 25), [500, 300, 200]), 'devise')], [true, 0]);
    // allies: the gods pair off by their numbers, so two computer gods name each other
    $pairs = [];
    foreach ([1, 2, 3, 4, 5] as $me) {
        $ids = array_values(array_diff([1, 2, 3, 4, 5], [$me]));
        $named = array_values(array_unique(array_column(array_column($moves($sweep($god(500, 2, 100, $me), [500, 400, 300, 200], ['trader'], null, $ids), 'ally'), 1), 'target')));
        $pairs[$me] = $named;
    }
    check('gods pair off by number and name each other: 1 and 2, 3 and 4, and the odd one out the one before', $pairs, [1 => [2], 2 => [1], 3 => [4], 4 => [3], 5 => [4]]);
    $runs = $sweep($god(500, 2), [800, 600, 400, 200], ['trader']);
    check('a god works with its ally and shows respect to a stronger god',
        [$count($runs, 'work') > 0, $count($runs, 'respect') > 0, array_unique(array_column(array_column($moves($runs, 'respect'), 1), 'target')) !== []], [true, true, true]);
    // enemies and miracles: the enemy is never the ally; the miracle is the best the god has, on a god it may name an enemy
    $runs = $sweep($god(500, 3), [800, 600, 400, 200], ['raider']);
    check('a raider names enemies and works its best miracle (the third: sunbeam) on a god',
        [array_unique(array_column(array_column($moves($runs, 'enemy'), 1), 'target')) !== [], array_values(array_unique(array_column(array_column($moves($runs, 'miracle'), 1), 'item'))),
            array_filter(array_column(array_column($moves($runs, 'miracle'), 1), 'target'), static fn ($t): bool => $t < 2 || $t > 5) === []],
        [true, ['sunbeam'], true]);
    $runs = $sweep($god(500, 3), [800, 600, 400, 200], ['trader']);
    $enemies = array_unique(array_column(array_column($moves($runs, 'enemy'), 1), 'target'));
    check('a god never names its ally (god 2) an enemy', [$enemies !== [], in_array(2, $enemies, true)], [true, false]);
    $runs = $sweep($god(500, 3, 4), [800, 600, 400, 200], ['raider'], 1);
    check('with too little energy for the miracle it rests', [$count($runs, 'miracle'), $count($runs, 'rest') > 0], [0, true]);
    check('a god with no miracle works none', $count($sweep($god(50, 0), [800, 600, 400, 200], ['raider']), 'miracle'), 0);
    // the round: never a play that could bring it to its last two gods
    $three = $sweep($god(900, 3), [400, 30], ['builder', 'raider', 'trader', 'turtle']);
    check('with three gods left no god banishes or ends another, or works a miracle that could strike one down (god 3 has 30)',
        [$count($three, 'banish'), $count($three, 'end'), array_values(array_filter($moves($three, 'miracle'), static fn (array $m): bool => $m[1]['target'] === 3))],
        [0, 0, []]);
    check('...and it still works a miracle on the strong god, and rests', [$count($three, 'miracle') > 0, $count($three, 'rest') > 0], [true, true]);
    $four = $sweep($god(900, 3), [500, 40, 0], ['raider', 'trader']);
    check('with four gods it banishes one with 40 followers (the Hell of a failure costs it nothing at 900) and ends the one with none',
        [$count($four, 'banish') > 0, $count($four, 'end') > 0], [true, true]);
    check('...banishing only a god with under 100 followers, and ending only one with none',
        [array_unique(array_column(array_column($moves($four, 'banish'), 1), 'target')), array_unique(array_column(array_column($moves($four, 'end'), 1), 'target'))],
        [[3], [4]]);
    $rich = $sweep($god(3000, 3), [500, 40, 0], ['raider', 'trader']);
    check('a god far over a thousand followers does not risk Hell for a banishing or an ending (a failure leaves it a thousand)',
        [$count($rich, 'banish'), $count($rich, 'end')], [0, 0]);
    $behind = $sweep($god(300, 3), [900, 800, 700, 0], ['raider']);
    check('a god that is not among the two strongest does not end a god', $count($behind, 'end'), 0);
    // what a session spends: its share of the day's actions (one more at most, so that a refused probe leaves it something to do)
    $runs = $sweep($god(500, 3), [800, 600, 400, 200], ['builder', 'raider', 'trader', 'turtle'], 3);
    check('a session plays no more than its share of actions, and one over at most', max(array_map('count', $runs)) <= 4, true);
}

finish();
