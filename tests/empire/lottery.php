<?php

declare(strict_types=1);

/**
 * Checks for the lottery module (modules/empire/lottery) against a RealmForge checkout: its rules on their own (what a
 * pick may be, quick picks and draws, matches, prizes, the jackpot's split and growth, and that a ticket is worth less
 * than its price), and then the module in a game on a throw-away database, with the Sovereign Stars ruleset: buying
 * through the host with its cap and daily limit, the draw with fixed dice, prizes, notices, the jackpot, the draw's
 * record, a draw made once for a day, and an empire that cannot be paid. The database part needs RealmForge 0.4 (module
 * API 2) and a MySQL or MariaDB server whose account may create databases named rf_test_*: set RF_TEST_DB_HOST,
 * RF_TEST_DB_PORT, RF_TEST_DB_USER and RF_TEST_DB_PASS. Without them it is skipped (and fails when RF_TEST_DB_REQUIRED
 * is set, as in CI).
 *
 *   php tests/empire/lottery.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/lottery.php';
require dirname(__DIR__) . '/lib/check.php';
$modules = dirname(__DIR__, 2) . '/modules/empire';
require "$modules/lottery/Rules.php";
use RealmForge\Modules\Lottery\Rules;

// A pick: five different whole numbers from 1 to 20, put in order
check('good pick', Rules::parse([12, '3', 20, 1, 7]), [[1, 3, 7, 12, 20], null]);
check('four numbers', Rules::parse([1, 2, 3, 4])[1], 'count');
check('six numbers', Rules::parse([1, 2, 3, 4, 5, 6])[1], 'count');
check('a repeat', Rules::parse([1, 2, 3, 4, 4])[1], 'repeat');
check('0', Rules::parse([0, 1, 2, 3, 4])[1], 'range');
check('21', Rules::parse([1, 2, 3, 4, 21])[1], 'range');
check('not a number', [Rules::parse([1, 2, 3, 4, 'x'])[1], Rules::parse([1, 2, 3, 4, '5.5'])[1], Rules::parse([1, 2, 3, 4, ''])[1]],
    ['range', 'range', 'range']);
check('every refusal has words', array_map(static fn(string $why): bool => strlen(Rules::reason($why)) > 10, ['count', 'repeat', 'range']),
    [true, true, true]);

// A quick pick and a draw: five different numbers in range, in order, whatever the dice give
$low = Rules::random(static fn(int $count): int => 0);
$high = Rules::random(static fn(int $count): int => $count - 1);
check('dice at the bottom', $low, [1, 2, 3, 4, 5]);
check('dice at the top', $high, [16, 17, 18, 19, 20]);
$all = true;
for ($i = 0; $i < 500; $i++) {
    $pick = Rules::random(static fn(int $count): int => random_int(0, $count - 1));
    $all = $all && Rules::parse($pick)[1] === null && $pick === array_values(array_unique($pick)) && $pick === (static function (array $p): array {
        sort($p);
        return $p;
    })($pick);
}
check('500 random picks are all valid', $all, true);
try {
    Rules::random(static fn(int $count): int => $count);
    $refused = 'accepted';
} catch (RangeException) {
    $refused = 'refused';
}
check('dice out of range refused', $refused, 'refused');

// Matches and prizes: 3 win twice the price, 4 twenty times, 5 the jackpot, fewer nothing
check('matches', [Rules::matches([1, 2, 3, 4, 5], [1, 2, 3, 4, 5]), Rules::matches([1, 2, 3, 4, 5], [4, 5, 6, 7, 8]),
    Rules::matches([1, 2, 3, 4, 5], [10, 11, 12, 13, 14])], [5, 2, 0]);
check('prizes', array_map(static fn(int $m): int => Rules::prize($m, 2500), [0, 1, 2, 3, 4, 5]), [0, 0, 0, 5000, 50000, 0]);

// The jackpot is split evenly, and what does not divide stays
check('split', [Rules::split(262000, 3), Rules::split(100, 1), Rules::split(100, 0), Rules::split(7, 9)],
    [[87333, 1], [100, 0], [0, 100], [0, 7]]);
// It grows by a share of each price, always less than a ticket costs
check('growth', [Rules::growth(2500, 60), Rules::growth(2500, 0), Rules::growth(999, 33), Rules::growth(2500, 99)],
    [1500, 0, 329, 2475]);
check('growth is less than the price', Rules::growth(2500, 99) < 2500 && Rules::growth(1, 99) < 1, true);

// The odds, by combinatorics: of the 15,504 different tickets, 1 matches all five numbers, 75 match four (5 ways to leave
// one out, 15 numbers to put in), 1,050 match three (10 triples, 105 pairs from the other fifteen), and so on down
check('tickets', Rules::tickets(), 15504);
check('odds', Rules::odds(), [3003, 6825, 4550, 1050, 75, 1]);
check('odds add up', array_sum(Rules::odds()), Rules::tickets());

// A ticket is worth less than its price: all the tickets together win the fixed prizes (1,050 x 2 + 75 x 20 = 3,600
// prices) and the jackpot once. It takes a jackpot of 11,904 prices to make a ticket worth its price.
$price = 2500;
check('fixed prizes of all tickets', Rules::payout($price, 0), 3600 * $price);
check('worth under a quarter of the price at the default jackpot', Rules::payout($price, 250000) * 4 < Rules::tickets() * $price, true);
check('break-even jackpot', [Rules::payout(1, 11904), Rules::payout(1, 11903)], [15504, 15503]);
// and a jackpot that gains less than a ticket costs cannot outrun that: it is worth less than a price after 5,000 tickets
check('jackpot after 5,000 tickets is still short of break-even', 250000 + 5000 * Rules::growth($price, 60) < 11904 * $price, true);

// ---- the module in a game, on a throw-away database (RealmForge 0.4's module API 2)
if (!interface_exists(\RealmForge\Core\ModuleHost::class)) {
    echo "skipped: the module needs RealmForge 0.4's module API 2, and this engine has none\n";
    finish();
}
foreach (['TestCase', 'DbTestCase'] as $helper) {
    if (!is_file("$engine/tests/php/$helper.php")) {
        echo "skipped: this engine has no tests/php/$helper.php to build a test database with\n";
        finish();
    }
    require_once "$engine/tests/php/$helper.php";
}

use RealmForge\Core\Clock;
use RealmForge\Core\Config;
use RealmForge\Core\Database;
use RealmForge\Core\GameError;
use RealmForge\Core\Lang;
use RealmForge\Core\Modules;
use RealmForge\Core\Random;
use RealmForge\Core\View;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\Game;
use RealmForge\Services\Migrator;
use RealmForge\Tests\DbTestCase;

/** Dice that give the numbers queued, in order, and the lowest number allowed when none is queued. */
final class QueueRandom implements Random
{
    /** @var list<float> */
    private array $queue = [];

    public function queue(float ...$numbers): void
    {
        array_push($this->queue, ...$numbers);
    }

    public function left(): int
    {
        return count($this->queue);
    }

    public function between(float $min, float $max): float
    {
        return $this->queue === [] ? $min : max($min, min($max, array_shift($this->queue)));
    }
}

/** The dice that make Rules::random() choose these numbers: each is the position among those not yet chosen. @return list<float> */
function diceFor(array $numbers): array
{
    sort($numbers);
    return array_map(static fn(int $n, int $i): float => $n - 1 - $i + 0.5, $numbers, array_keys($numbers));
}

/** What a call is refused with, or "accepted". */
function refusal(callable $call): string
{
    try {
        $call();
        return 'accepted';
    } catch (GameError $e) {
        return $e->key;
    }
}

$server = DbTestCase::serverSettings();
$name = $server === null ? ['skip' => 'database checks need RF_TEST_DB_USER (and RF_TEST_DB_HOST, RF_TEST_DB_PORT, RF_TEST_DB_PASS)']
    : DbTestCase::createDatabase();
if (is_array($name)) {
    echo 'skipped: ' . $name['skip'] . "\n";
    if (getenv('RF_TEST_DB_REQUIRED') !== false) {
        check('a test database is available (RF_TEST_DB_REQUIRED is set)', false, true);
    }
    finish();
}
register_shutdown_function(static fn() => DbTestCase::dropDatabase($name));

// Keep the checks away from the engine checkout's own local settings
putenv('REALMFORGE_LOCAL_CONFIG=' . sys_get_temp_dir() . '/realmforge_test_no_local_config.php');
putenv('REALMFORGE_SETUP_KEEP=1');
$config = Config::load();
$config['database'] = $server + ['database' => $name, 'configured' => true];
$config['game']['ruleset'] = 'sovereign';
$db = new Database($config);
// the engine's own ruleset builds the schema: hearthvale from 0.7, demo before it
$schemaKey = is_dir("$engine/rulesets/hearthvale") ? 'hearthvale' : 'demo';
check('test database built', (new Migrator($db, $schemaKey))->migrate()['success'], true);

$clock = new Clock(1_800_000_000);
$dice = new QueueRandom();
$game = new Game($db, EmpireFamily::ruleset('sovereign', $dir), $config, $clock, $dice);
$roundId = $game->rounds->start('Round 1', 30);
$users = [];
$empires = [];
foreach (['alice' => 'Altair', 'bob' => 'Borealis', 'carol' => 'Caelum', 'dave' => 'Deneb', 'erin' => null] as $who => $empireName) {
    $users[$who] = $game->players->register($who, "$who@example.test", 'password-123');
    $empires[$who] = $empireName === null ? 0 : $game->empires->create($roundId, $users[$who], $empireName, [])->id;
}

$moduleList = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'sovereign');
check('manifest has no problems', $moduleList->manifest('lottery')[1], []);
$moduleList->install('lottery');
$moduleList->enable('lottery');
$lottery = $moduleList->boot($game)['lottery'] ?? null;
check('module loaded', $lottery !== null, true);
if ($lottery === null) {
    finish();
}

// It sets needs_ruleset_entry, so a ruleset with no modules.lottery entry doesn't load it (engines that read the key)
$noEntry = ($moduleList->manifest('lottery')[0]['needs_ruleset_entry'] ?? false) === true;
check('manifest needs a ruleset entry', $noEntry, true);
check('manifest groups it under Economy on the admin\'s Modules page', $moduleList->manifest('lottery')[0]['category'] ?? null, 'Economy');
if (method_exists(Modules::class, 'offReason')) {
    $shires = new Game($db, EmpireFamily::ruleset('shires', $dir), $config, $clock, $dice);
    $shireModules = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'shires');
    check('not loaded where the ruleset has no entry', isset($shireModules->boot($shires)['lottery']), false);
}

$credits = static fn(string $who): int => $game->store->load($empires[$who])->state->resource('credits');
$jackpot = static fn(): int => (int)$db->fetchValue('SELECT amount FROM mod_lottery_jackpots WHERE round_id = :r', ['r' => $roundId]);
$buy = static fn(string $who, ?array $numbers): array => $lottery->buyTicket($users[$who], $numbers);
$tickets = static fn(): array => array_map(static fn(array $t): array => [$t['numbers'], $t['matches'] === null ? null : (int)$t['matches'], (int)$t['prize']],
    $db->fetchAll('SELECT numbers, matches, prize FROM mod_lottery_tickets ORDER BY ticket_id'));
$notices = static fn(string $who, string $event): array => array_values(array_filter($game->news->forSubject($roundId, $empires[$who], 100),
    static fn(array $n): bool => $n['event'] === "module.lottery.$event"));
$draw = static fn(array $drawn, int $day) => $game->hooks->fire('round.daily', ['round_id' => $roundId, 'day' => $day,
    'empires' => array_values(array_filter($empires))]);

// Before any ticket: the page shows the seed as the jackpot and, for a player with an empire, a form
$page = static fn(?string $who): array => $lottery->pageData($who === null ? null : $users[$who]);
check('page for a visitor, resource from the ruleset', array_intersect_key($page(null), array_flip(['jackpot', 'resource', 'canBuy', 'waiting', 'last'])),
    ['jackpot' => 250000, 'resource' => 'credits', 'canBuy' => false, 'waiting' => [], 'last' => null]);
check('page for a player', [$page('alice')['canBuy'], $page('erin')['canBuy']], [true, false]);

// Buying: the price comes off, the ticket is written and 60% of the price joins the jackpot, in one move
$one = $buy('alice', [5, 4, 3, 2, 1]);
check('a ticket', [$one['stake'], $one['net'], $one['balance'], $one['turns'], $one['result']['numbers']], [2500, -2500, 7500, 0, '1,2,3,4,5']);
check('jackpot grew by 60% of the price', $jackpot(), 251500);
check('the player has the ticket waiting', $page('alice')['waiting'], [['numbers' => '1,2,3,4,5']]);
$buy('alice', [1, 2, 3, 10, 20]);
$buy('alice', [6, 7, 8, 9, 12]);
check('alice: three tickets cost 7,500', $credits('alice'), 2500);
// Refusals take nothing: the day's limit (3), the cap on a stake, a player with no empire
check('a fourth ticket in a day', refusal(fn() => $buy('alice', [1, 2, 3, 4, 6])), 'daily_limit');
check('the cap on a stake', [$moduleList->saveSettings('lottery', ['price' => 3000, 'seed' => 250000, 'share' => 60]),
    refusal(fn() => $buy('bob', [1, 2, 3, 4, 6]))], [[], 'stake_too_high']);
check('price back to 2,500', $moduleList->saveSettings('lottery', ['price' => 2500, 'seed' => 250000, 'share' => 60]), []);
check('no empire', refusal(fn() => $buy('erin', [1, 2, 3, 4, 6])), 'no_empire');
check('a bad pick is refused whole', array_map(static function (array $pick) use ($buy): string {
    try {
        $buy('bob', $pick);
        return 'accepted';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
}, [[1, 2, 3, 4], [1, 2, 3, 3, 4], [0, 1, 2, 3, 4], [1, 2, 3, 4, 21]]), [Rules::reason('count'), Rules::reason('repeat'), Rules::reason('range'),
    Rules::reason('range')]);
check('refusals took nothing', [$credits('alice'), $credits('bob'), $jackpot()], [2500, 10000, 254500]);

// A quick pick draws its numbers with the game's dice
$dice->queue(...diceFor([1, 2, 3, 10, 11]));
check('quick pick', $buy('bob', null)['result']['numbers'], '1,2,3,10,11');
check('quick pick used five dice', $dice->left(), 0);
$buy('bob', [1, 2, 3, 10, 11]);
$buy('bob', [4, 5, 6, 7, 8]);
$buy('carol', [1, 2, 3, 10, 11]);
$buy('carol', [1, 10, 15, 16, 17]);
check('eight tickets, jackpot 250,000 + 8 x 1,500', [(int)$db->fetchValue('SELECT COUNT(*) FROM mod_lottery_tickets'), $jackpot()], [8, 262000]);

// The draw (day 1): 1 2 3 10 11. Three tickets match all five and share 262,000: 87,333 each and 1 left over, which
// stays in the jackpot with the seed. Alice's 4 matches win 20 prices and her 3 matches 2 prices.
$dice->queue(...diceFor([1, 2, 3, 10, 11]));
$draw([], 1);
check('draw used five dice', $dice->left(), 0);
check('tickets scored', $tickets(), [['1,2,3,4,5', 3, 5000], ['1,2,3,10,20', 4, 50000], ['6,7,8,9,12', 0, 0], ['1,2,3,10,11', 5, 87333],
    ['1,2,3,10,11', 5, 87333], ['4,5,6,7,8', 0, 0], ['1,2,3,10,11', 5, 87333], ['1,10,15,16,17', 2, 0]]);
check('prizes paid', [$credits('alice'), $credits('bob'), $credits('carol')], [2500 + 55000, 2500 + 2 * 87333, 5000 + 87333]);
check('the draw is on record', array_values(array_map('strval', $db->fetchOne('SELECT day, numbers, tickets, winners, jackpot_before, jackpot_after
    FROM mod_lottery_draws WHERE round_id = :r', ['r' => $roundId]))), ['1', '1,2,3,10,11', '8', '5', '262000', '250001']);
check('jackpot is the seed and the remainder', $jackpot(), 250001);
check('every ticket is in the draw', (int)$db->fetchValue('SELECT COUNT(*) FROM mod_lottery_tickets WHERE draw_id IS NULL'), 0);
check('alice is told of each ticket', array_map(static fn(array $n): array => [$n['event'], $n['params']['matches']], $notices('alice', 'won')
    + $notices('alice', 'lost')), [['module.lottery.won', 4], ['module.lottery.won', 3]]);
check('alice\'s losing ticket', array_column($notices('alice', 'lost'), 'params'),
    [['matches' => 0, 'numbers' => '1, 2, 3, 10, 11', 'ticket' => '6, 7, 8, 9, 12']]);
check('alice\'s winning notice', $notices('alice', 'won')[0]['params'],
    ['matches' => 4, 'numbers' => '1, 2, 3, 10, 11', 'ticket' => '1, 2, 3, 10, 20', 'prize' => 50000, 'resource' => 'credits']);
check('carol is told twice', [count($notices('carol', 'won')), count($notices('carol', 'lost'))], [1, 1]);
$public = array_values(array_filter($game->news->feed($roundId, 100), static fn(array $n): bool => $n['event'] === 'module.lottery.jackpot'));
check('the jackpot is on the public feed, once for each winning ticket', array_map(static fn(array $n): array => [$n['params']['empire'], $n['params']['prize']], $public),
    [['Caelum', 87333], ['Borealis', 87333], ['Borealis', 87333]]);

// A day is drawn once, and an empty day is not drawn
$dice->queue(0.5);
$draw([], 1);
$clock->advance(86400);
$draw([], 2);
check('nothing drawn twice or for no tickets', [(int)$db->fetchValue('SELECT COUNT(*) FROM mod_lottery_draws'), $dice->left(), $credits('alice')],
    [1, 1, 57500]);
$dice->between(0, 1);   // use up the die left over

// Day 2, through the game's own daily run: Carol's ticket matches all five, but she falls out of the game before the
// draw and cannot be paid; the jackpot stays whole. With nothing queued the dice give the lowest numbers, 1 2 3 4 5.
$buy('alice', [1, 2, 3, 4, 9]);
$buy('carol', [1, 2, 3, 4, 5]);
$buy('dave', [16, 17, 18, 19, 20]);
check('three tickets for day 2', $jackpot(), 250001 + 3 * 1500);
$db->execute("UPDATE empires SET status = 'dead' WHERE empire_id = :e", ['e' => $empires['carol']]);
$game->daily();
$day2 = $db->fetchOne('SELECT day, numbers, tickets, winners, jackpot_before, jackpot_after FROM mod_lottery_draws WHERE day = 2');
check('day 2 drawn by the daily run', $day2 === null ? null : array_values(array_map('strval', $day2)), ['2', '1,2,3,4,5', '3', '1', '254501', '254501']);
check('day 2 tickets', array_slice($tickets(), 8), [['1,2,3,4,9', 4, 50000], ['1,2,3,4,5', 5, 0], ['16,17,18,19,20', 0, 0]]);
check('Carol was not paid or told, the others were', [$credits('carol') + 2500, count($notices('carol', 'won')), count($notices('alice', 'won')),
    count($notices('dave', 'lost'))], [92333, 1, 3, 1]);

// The page, as a visitor and as a player
$csrf = new class {
    public function field(): string
    {
        return '<input type="hidden" name="csrf" value="x">';
    }
};
$view = (new View([], null))->withDir("$modules/lottery/views");
$show = static fn(?string $who): string => $view->render('lottery', $page($who) + ['lang' => new Lang('sovereign'), 'csrf' => $csrf], null);
$visitor = $show(null);
$player = $show('alice');
$noEmpire = $show('erin');
check('page: jackpot, the last draw and its winners for everyone', [str_contains($visitor, '254,501'), str_contains($visitor, '1, 2, 3, 4, 5'),
    str_contains($visitor, 'Altair'), str_contains($visitor, 'Caelum')], [true, true, true, false]);
check('page: no form for a visitor or a player with no empire', [str_contains($visitor, 'Quick pick'), str_contains($noEmpire, 'Quick pick'),
    str_contains($noEmpire, 'You need an empire')], [false, false, true]);
check('page: the form for a player', [str_contains($player, 'Quick pick'), substr_count($player, 'name="pick[]"'), str_contains($player, 'name="csrf"')],
    [true, 20, true]);

finish();
