<?php

declare(strict_types=1);

/**
 * Checks for the moneylender module (modules/empire/moneylender) against a RealmForge checkout: its rules on their own
 * (worth, the credit limit, interest and the vault's fee rounded up, the vault's largest deposit, a collection's order,
 * reading a typed amount), the tables its migration makes, and then the module in a game on a throw-away database, with
 * the Sovereign Stars ruleset given a `modules.moneylender` entry and a `networth` section for the test: borrowing
 * against worth and the ruleset's cap, interest added once a day, repayment, an overdue loan and its collection from the
 * empire and then the vault, the debt that stays and the borrowing ban, a vault with its fee and cap, the admin's
 * switches and settings, and the host's own limits. The database part needs RealmForge 0.5 (module API 2) and a MySQL or
 * MariaDB server whose account may create databases named rf_test_*: set RF_TEST_DB_HOST, RF_TEST_DB_PORT,
 * RF_TEST_DB_USER and RF_TEST_DB_PASS. Without them it is skipped (and fails when RF_TEST_DB_REQUIRED is set, as in CI).
 *
 *   php tests/empire/moneylender.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/moneylender.php';
require dirname(__DIR__) . '/lib/check.php';
$modules = dirname(__DIR__, 2) . '/modules/empire';
require "$modules/moneylender/Rules.php";
use RealmForge\Modules\Moneylender\Rules;

// What an empire is worth: its net worth, or its score where the ruleset works out none
check('worth is the net worth', Rules::worth(5000, 300), 5000);
check('worth falls back to the score', [Rules::worth(0, 300), Rules::worth(0, 0), Rules::worth(-4, -9)], [300, 0, 0]);

// The most an empire may owe: a percent of its worth rounded down, never above the ruleset's cap
check('credit limit', [Rules::creditLimit(6000, 50, 4000), Rules::creditLimit(10000, 50, 4000), Rules::creditLimit(10000, 50, null)],
    [3000, 4000, 5000]);
check('credit limit rounds down', [Rules::creditLimit(271, 50, null), Rules::creditLimit(99, 1, null), Rules::creditLimit(0, 50, null)],
    [135, 0, 0]);
check('credit limit over 100 percent, and with a huge worth', [Rules::creditLimit(271, 1000, null), Rules::creditLimit(1_000_000_000_000, 100000, null)],
    [2710, 1_000_000_000_000_000]);

// Interest and the vault's fee are rounded up, so a rate above 0 never rounds down to nothing
check('charge', [Rules::charge(1000, 100), Rules::charge(1010, 100), Rules::charge(150, 100), Rules::charge(3, 100), Rules::charge(10000, 5000)],
    [10, 11, 2, 1, 5000]);
check('no charge', [Rules::charge(0, 100), Rules::charge(1000, 0), Rules::charge(-5, 100)], [0, 0, 0]);
check('charge of a huge sum does not overflow', Rules::charge(999_999_999_999, 10000), 999_999_999_999);

// A deposit: the fee off the top, and what is left goes in
check('deposit', [Rules::deposit(10000, 100), Rules::deposit(150, 100), Rules::deposit(1, 100), Rules::deposit(100, 0)],
    [[100, 9900], [2, 148], [1, 0], [0, 100]]);
// The most that fits: 1,011 less its fee of 11 is exactly 1,000; one more unit would put in 1,001
check('largest deposit for a room', [Rules::maxDeposit(1000, 100, 5000), Rules::maxDeposit(100, 100, 200), Rules::maxDeposit(1000, 100, 500),
    Rules::maxDeposit(0, 100, 500), Rules::maxDeposit(1000, 0, 5000)], [1011, 102, 500, 0, 1000]);
check('what it puts in fits the room', array_map(static fn(int $room): bool => Rules::deposit(Rules::maxDeposit($room, 137, 100000), 137)[1] <= $room
    && Rules::deposit(Rules::maxDeposit($room, 137, 100000) + 1, 137)[1] > $room, [1, 50, 999, 4321]), [true, true, true, true]);

// A collection takes from what the empire holds first, then from the vault, each only down to nothing
check('collect from the empire alone', Rules::collect(100, 500, 50), [100, 0, 0]);
check('collect from the empire and then the vault', Rules::collect(5101, 3000, 11880), [3000, 2101, 0]);
check('collect leaves what it could not take', Rules::collect(4000, 100, 1980), [100, 1980, 1920]);
check('collect from nothing', [Rules::collect(5, 0, 0), Rules::collect(0, 10, 10)], [[0, 0, 5], [0, 0, 0]]);

// A typed amount
check('amounts read', [Rules::parseAmount('12,500'), Rules::parseAmount(' 7 '), Rules::parseAmount(12), Rules::parseAmount('999999999999')],
    [12500, 7, 12, 999_999_999_999]);
check('amounts refused', array_map(static fn(mixed $x): ?int => Rules::parseAmount($x), ['0', '-5', '1.5', '', 'abc', '1000000000000', null, ['x'], 0, 1.0]),
    array_fill(0, 10, null));

// The migration changes only the module's own tables
$sql = (string)file_get_contents("$modules/moneylender/migrations/0001_moneylender.sql");
preg_match_all('/^\s*(?:CREATE TABLE(?: IF NOT EXISTS)?|ALTER TABLE|DROP TABLE(?: IF EXISTS)?|INSERT INTO|UPDATE|DELETE FROM)\s+`?(\w+)/mi', $sql, $named);
check('migration names its tables', array_values(array_unique($named[1])), ['mod_moneylender_accounts', 'mod_moneylender_ledger', 'mod_moneylender_days']);
check('migration touches no other table', array_values(array_filter($named[1], static fn(string $t): bool => !str_starts_with($t, 'mod_moneylender_'))), []);
check('manifest is valid JSON with the settings the class reads', array_keys((array)(json_decode((string)file_get_contents("$modules/moneylender/module.json"), true)['settings'] ?? [])),
    ['loans', 'vault', 'credit_share', 'interest', 'term', 'ban_days', 'vault_fee', 'vault_cap']);

// ---- the module in a game, on a throw-away database (RealmForge 0.5's module API 2)
if (!interface_exists(\RealmForge\Core\ModuleHost::class)) {
    echo "skipped: the module needs RealmForge's module API 2, and this engine has none\n";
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
use RealmForge\Core\Rulesets;
use RealmForge\Core\SystemRandom;
use RealmForge\Core\View;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\Game;
use RealmForge\Rulesets\Sovereign\SovereignRuleset;
use RealmForge\Services\Migrator;
use RealmForge\Tests\DbTestCase;

/** What a call is refused with: the module's own words, the host's key, or "accepted". */
function refusal(callable $call): string
{
    try {
        $call();
        return 'accepted';
    } catch (DomainException $e) {
        return $e->getMessage();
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

// Sovereign Stars with what the module needs from a ruleset, for the test only: its entry (credits, at most 4,000 owed, ten
// moves a player a day, and the credits and notices it may change) and a net worth that counts the unused `command`
// resource one for one, so a test sets an empire's worth by setting that resource.
EmpireFamily::ruleset('sovereign', $dir);   // loads the ruleset's own class
$def = Rulesets::load('sovereign', $dir);
$def['modules'] = ['moneylender' => ['resource' => 'credits', 'max_stake' => 4000, 'daily' => 10, 'allow' => ['credits', 'notice']]];
$def['networth'] = ['resources' => ['command' => 1]];
$ruleset = new SovereignRuleset($def);

const T0 = 1_800_000_000;
const WEEK = 7 * 86400;
$clock = new Clock(T0);
$game = new Game($db, $ruleset, $config, $clock, new SystemRandom());
$roundId = $game->rounds->start('Round 1', 60);
$users = [];
$empires = [];
foreach (['alice', 'bob', 'carol', 'dave', 'erin', 'frank', 'gina'] as $who) {
    $users[$who] = $game->players->register($who, "$who@example.test", 'password-123');
    $empires[$who] = $who === 'erin' ? 0 : $game->empires->create($roundId, $users[$who], ucfirst($who) . 'ia', [])->id;
}
/** An empire's worth, set directly: the `command` resource that the test's net worth counts, and the saved net worth. */
$setWorth = static function (string $who, int $worth) use ($db, $empires): void {
    $db->execute("INSERT INTO empire_resources (empire_id, item_key, amount) VALUES (:e, 'command', :a) ON DUPLICATE KEY UPDATE amount = :b",
        ['e' => $empires[$who], 'a' => $worth, 'b' => $worth]);
    $db->execute('UPDATE empires SET networth = :n WHERE empire_id = :e', ['n' => $worth, 'e' => $empires[$who]]);
};
foreach (['alice' => 6000, 'bob' => 10000, 'carol' => 10000, 'dave' => 10000, 'frank' => 10000, 'gina' => 10000] as $who => $worth) {
    $setWorth($who, $worth);
}

$moduleList = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'sovereign');
check('manifest has no problems', $moduleList->manifest('moneylender')[1], []);
$moduleList->install('moneylender');
$moduleList->enable('moneylender');
$lender = $moduleList->boot($game)['moneylender'] ?? null;
check('module loaded', $lender !== null, true);
if ($lender === null) {
    finish();
}
check('the module made its three tables', count($db->fetchAll("SHOW TABLES LIKE 'mod\\_moneylender\\_%'")), 3);

// It sets needs_ruleset_entry, so a ruleset with no modules.moneylender entry does not load it
check('manifest needs a ruleset entry', ($moduleList->manifest('moneylender')[0]['needs_ruleset_entry'] ?? false) === true, true);
check('manifest groups it under Economy on the admin\'s Modules page', $moduleList->manifest('moneylender')[0]['category'] ?? null, 'Economy');
if (method_exists(Modules::class, 'offReason')) {
    $shires = new Game($db, EmpireFamily::ruleset('shires', $dir), $config, $clock, new SystemRandom());
    $shireModules = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'shires');
    check('not loaded where the ruleset has no entry', isset($shireModules->boot($shires)['moneylender']), false);
}

// The admin's settings: every value is checked and nothing is saved while one is wrong
$settings = ['loans' => true, 'vault' => true, 'credit_share' => 50, 'interest' => 100, 'term' => 7, 'ban_days' => 3, 'vault_fee' => 100,
    'vault_cap' => 20000];
$set = static fn(array $over): array => $moduleList->saveSettings('moneylender', $over + $settings);
check('defaults before anything is saved', $moduleList->settings('moneylender'), ['loans' => true, 'vault' => true, 'credit_share' => 50,
    'interest' => 100, 'term' => 7, 'ban_days' => 3, 'vault_fee' => 100, 'vault_cap' => 100000]);
check('bad settings are all named', array_keys($set(['credit_share' => 0, 'interest' => 10001, 'term' => 0, 'ban_days' => -1, 'vault_fee' => 5001,
    'vault_cap' => 0])), ['credit_share', 'interest', 'term', 'ban_days', 'vault_fee', 'vault_cap']);
check('a bad value saves nothing, not even the good ones', $moduleList->settings('moneylender')['vault_cap'] . '/' . $moduleList->settings('moneylender')['term'], '100000/7');
check('settings saved', [$set([]), $moduleList->settings('moneylender')], [[], $settings]);

$credits = static fn(string $who): int => $game->store->load($empires[$who])->state->resource('credits');
$setCredits = static fn(string $who, int $n) => $db->execute("INSERT INTO empire_resources (empire_id, item_key, amount) VALUES (:e, 'credits', :a)
    ON DUPLICATE KEY UPDATE amount = :b", ['e' => $empires[$who], 'a' => $n, 'b' => $n]);
$account = static fn(string $who): array => array_map('intval', array_filter($db->fetchOne('SELECT owed, due_at, interest_day, banned_until, vault
    FROM mod_moneylender_accounts WHERE empire_id = :e', ['e' => $empires[$who]]) ?? [], static fn($v) => $v !== null));
$ledger = static fn(string $who): array => array_map(static fn(array $r): array => [$r['kind'], (int)$r['amount'], (int)$r['fee'], (int)$r['owed_after'],
    (int)$r['vault_after']], $db->fetchAll('SELECT kind, amount, fee, owed_after, vault_after FROM mod_moneylender_ledger WHERE empire_id = :e
    ORDER BY ledger_id', ['e' => $empires[$who]]));
$notices = static fn(string $who, string $event): array => array_values(array_filter($game->news->forSubject($roundId, $empires[$who], 100),
    static fn(array $n): bool => $n['event'] === "module.moneylender.$event"));
$fire = static fn(int $day) => $game->hooks->fire('round.daily', ['round_id' => $roundId, 'day' => $day,
    'empires' => array_values(array_filter($empires, static fn(int $id): bool => (bool)$db->fetchValue("SELECT 1 FROM empires WHERE empire_id = :e
        AND status = 'active'", ['e' => $id])))]);
$page = static fn(?string $who): array => $lender->pageData($who === null ? null : $users[$who]);
$when = static fn(int $t): string => gmdate('Y-m-d H:i', $t) . ' UTC';
// The page's template, drawn as a player would see it
$csrf = new class {
    public function field(): string
    {
        return '<input type="hidden" name="csrf" value="x">';
    }
};
$view = (new View([], null))->withDir("$modules/moneylender/views");
$show = static fn(?string $who): string => $view->render('moneylender', $page($who) + ['lang' => new Lang('sovereign'), 'csrf' => $csrf], null);

// Before anything: worth, limit and what an empire holds, on the page; a visitor and a player with no empire see no forms
check('page for a visitor', array_intersect_key($page(null), array_flip(['resource', 'empire', 'owed', 'vault'])),
    ['resource' => 'credits', 'empire' => false, 'owed' => 0, 'vault' => 0]);
check('page for a player with no empire', $page('erin')['empire'], false);
check('page: alice\'s worth 6,000 gives a limit of 3,000, under the ruleset\'s cap of 4,000',
    array_intersect_key($page('alice'), array_flip(['worth', 'limit', 'room', 'owed', 'held'])), ['worth' => 6000, 'limit' => 3000, 'room' => 3000, 'owed' => 0, 'held' => 10000]);
check('page: bob\'s limit is held to the cap, 4,000 and not 5,000', [$page('bob')['worth'], $page('bob')['limit']], [10000, 4000]);

// ---- borrowing, at the start (T0)
$one = $lender->borrow($users['alice'], 1000);
check('a loan', [$one['kind'], $one['net'], $one['balance'], $one['turns'], $one['result']], ['borrow', 1000, 11000, 0, ['owed' => 1000, 'due_at' => T0 + WEEK]]);
check('the account', $account('alice'), ['owed' => 1000, 'due_at' => T0 + WEEK, 'interest_day' => 0, 'banned_until' => 0, 'vault' => 0]);
check('borrowed notice, worded by the ruleset with these parameters', $notices('alice', 'borrowed')[0]['params'],
    ['amount' => 1000, 'owed' => 1000, 'days' => 7, 'net' => 1000, 'stake' => 0, 'kind' => 'borrow', 'resource' => 'credits']);
check('over the limit: 3,000 less the 1,000 already owed leaves 2,000', refusal(fn() => $lender->borrow($users['alice'], 2001)),
    'You may borrow at most 2,000 more.');
check('not a whole number', [refusal(fn() => $lender->borrow($users['alice'], 0)), refusal(fn() => $lender->borrow($users['alice'], -5))],
    ['Give a whole number of at least 1.', 'Give a whole number of at least 1.']);
check('refusals took nothing', [$credits('alice'), $account('alice')['owed']], [11000, 1000]);
$lender->borrow($users['alice'], 2000);
check('borrowing more adds to the loan and leaves the due date', [$credits('alice'), $account('alice')['owed'], $account('alice')['due_at']],
    [13000, 3000, T0 + WEEK]);
check('at the limit', refusal(fn() => $lender->borrow($users['alice'], 1)), 'You already owe as much as the moneylender allows.');
$lender->borrow($users['bob'], 4000);
check('bob borrows up to the cap', [$credits('bob'), $account('bob')['owed'], refusal(fn() => $lender->borrow($users['bob'], 1))],
    [14000, 4000, 'You already owe as much as the moneylender allows.']);
check('no empire', refusal(fn() => $lender->borrow($users['erin'], 100)), 'no_empire');

// ---- the vault: the fee comes off the amount, and the rest leaves the empire
$put = $lender->deposit($users['bob'], 12000);
check('a deposit of 12,000 pays a fee of 120', [$put['net'], $put['result']], [-12000, ['fee' => 120, 'put' => 11880, 'vault' => 11880]]);
check('the vault is out of the empire', [$credits('bob'), $account('bob')['vault']], [2000, 11880]);
$lender->deposit($users['carol'], 2000);
check('carol: 2,000 gives 1,980', [$credits('carol'), $account('carol')['vault']], [8000, 1980]);

// ---- the daily run adds interest once a day: 1% rounded up
$fire(1);
check('day 1: 3,000 gains 30 and 4,000 gains 40', [$account('alice')['owed'], $account('bob')['owed'], $account('alice')['interest_day']], [3030, 4040, 1]);
$fire(1);
check('the same day twice adds nothing', [$account('alice')['owed'], $account('bob')['owed']], [3030, 4040]);
$fire(2);
check('day 2: 30.3 rounds up to 31 and 40.4 to 41', [$account('alice')['owed'], $account('bob')['owed']], [3061, 4081]);
check('alice\'s ledger', $ledger('alice'), [['loan', 1000, 0, 1000, 0], ['loan', 2000, 0, 3000, 0], ['interest', 30, 0, 3030, 0], ['interest', 31, 0, 3061, 0]]);
check('interest notice', $notices('alice', 'interest')[0]['params'], ['amount' => 31, 'owed' => 3061, 'resource' => 'credits']);
check('the last day seen is kept', (int)$db->fetchValue('SELECT last_day FROM mod_moneylender_days WHERE round_id = :r', ['r' => $roundId]), 2);

// ---- repaying, any part at any time
$part = $lender->repay($users['alice'], 1061);
check('repay part', [$part['net'], $part['result'], $credits('alice')], [-1061, ['paid' => 1061, 'owed' => 2000], 11939]);
check('the due date stays after a part', $account('alice')['due_at'], T0 + WEEK);
$rest = $lender->repay($users['alice'], null);
check('repay all that can be paid clears the loan and its due date', [$rest['result'], $credits('alice'), $account('alice')['owed'],
    isset($account('alice')['due_at'])], [['paid' => 2000, 'owed' => 0], 9939, 0, false]);
check('nothing left to repay', [refusal(fn() => $lender->repay($users['alice'], 10)), refusal(fn() => $lender->repay($users['alice'], null))],
    ['You owe the moneylender nothing.', 'You owe the moneylender nothing.']);
check('repaid notice', $notices('alice', 'repaid')[1]['params']['amount'] ?? null, 1061);

// A loan opened after a daily run first pays interest at the next run, not the same day's
$lender->borrow($users['carol'], 3000);
check('carol: a loan after day 2 (interest paid up to day 2)', [$credits('carol'), $account('carol')['owed'], $account('carol')['interest_day']], [11000, 3000, 2]);
$fire(2);
check('day 2 again does not charge her', $account('carol')['owed'], 3000);
$setCredits('carol', 100);   // a thief has been at her
$lender->borrow($users['gina'], 1000);
$db->execute("UPDATE empires SET status = 'dead' WHERE empire_id = :e", ['e' => $empires['gina']]);

// ---- the week is out: the loans that are due fall overdue, but are collected at the daily run
$clock->advance(WEEK);
check('an overdue loan blocks borrowing before it is even collected', [refusal(fn() => $lender->borrow($users['carol'], 1)),
    refusal(fn() => $lender->borrow($users['bob'], 1))], ['Your loan is overdue. Repay it before you borrow again.', 'Your loan is overdue. Repay it before you borrow again.']);
$lender->borrow($users['dave'], 1000);
check('dave borrows now: due a week from now', [$account('dave')['due_at'], $account('dave')['interest_day']], [T0 + 2 * WEEK, 2]);
$fire(3);
// bob: 4,081 + 41 = 4,122 owed. The empire holds 2,000, the vault 11,880: 2,000 + 2,122 are taken, nothing is left.
check('bob is collected: the empire first, then the vault', [$credits('bob'), $account('bob')['vault'], $account('bob')['owed'], isset($account('bob')['due_at'])],
    [0, 11880 - 2122, 0, false]);
check('bob is banned for three days', $account('bob')['banned_until'], T0 + WEEK + 3 * 86400);
check('collected notice', $notices('bob', 'collected')[0]['params'], ['taken' => 2000, 'vault' => 2122, 'left' => 0, 'ban' => 3, 'resource' => 'credits']);
check('bob\'s ledger ends in the collection', array_slice($ledger('bob'), -2), [['interest', 41, 0, 4122, 9758 + 2122], ['collection', 4122, 0, 0, 9758]]);
// carol: 3,000 + 30 = 3,030 owed. 100 held and 1,980 in the vault: 2,080 taken, 950 stays as debt.
check('carol: all that could be taken, and the rest stays as debt', [$credits('carol'), $account('carol')['vault'], $account('carol')['owed']], [0, 0, 950]);
check('carol\'s due date stays, her ban is set', [$account('carol')['due_at'], $account('carol')['banned_until']], [T0 + WEEK, T0 + WEEK + 3 * 86400]);
check('carol\'s notice', $notices('carol', 'collected')[0]['params'], ['taken' => 100, 'vault' => 1980, 'left' => 950, 'ban' => 3, 'resource' => 'credits']);
check('dave: interest, not collected yet', [$account('dave')['owed'], $credits('dave')], [1010, 11000]);
check('an empire out of the game is left alone', [$account('gina')['owed'], $account('gina')['interest_day']], [1000, 2]);
check('the ban', refusal(fn() => $lender->borrow($users['bob'], 100)), 'The moneylender will not lend to you until ' . $when(T0 + WEEK + 3 * 86400) . '.');
$banned = $show('bob');

// The debt that stays is collected again each day, with a day's interest; nothing is left to take
$fire(4);
check('day 4: carol owes 950 and 10 more, nothing left to take', [$account('carol')['owed'], $credits('carol')], [960, 0]);
check('day 4: dave\'s 1,010 gains 11', $account('dave')['owed'], 1021);
check('carol\'s ledger', array_slice($ledger('carol'), -4), [['interest', 30, 0, 3030, 1980], ['collection', 2080, 0, 950, 0], ['interest', 10, 0, 960, 0],
    ['collection', 0, 0, 960, 0]]);
// She gets some money and clears the debt: asking for more than she owes pays only what is owed
check('repay with nothing to pay with', refusal(fn() => $lender->repay($users['carol'], null)), 'You have nothing to pay with.');
check('repay more than the empire holds', refusal(fn() => $lender->repay($users['carol'], 10)), 'not_enough');
$setCredits('carol', 5000);
$cleared = $lender->repay($users['carol'], 100000);
check('repay more than is owed pays what is owed', [$cleared['result'], $credits('carol'), $account('carol')['owed'], isset($account('carol')['due_at'])],
    [['paid' => 960, 'owed' => 0], 4040, 0, false]);
check('the ban outlasts the debt', refusal(fn() => $lender->borrow($users['carol'], 100)), 'The moneylender will not lend to you until ' . $when(T0 + WEEK + 3 * 86400) . '.');

// ---- the admin's switches
$set(['loans' => false]);
check('loans off: no new loan', refusal(fn() => $lender->borrow($users['dave'], 1)), 'The moneylender is not making loans right now.');
check('loans off: the page says so, and offers no borrow form', [$page('dave')['loans']], [false]);
$lender->repay($users['dave'], 21);
check('loans off: a loan can still be repaid', [$account('dave')['owed'], $credits('dave')], [1000, 11000 - 21]);
$fire(5);
check('loans off: interest still runs', $account('dave')['owed'], 1010);
$set(['loans' => true]);

// ---- the vault: cap, fee and what thieves can reach
$setCredits('dave', 10979);
$lender->deposit($users['dave'], 10000);
check('dave: a deposit of 10,000 pays 100', [$credits('dave'), $account('dave')['vault']], [979, 9900]);
$setCredits('dave', 0);   // a thief takes everything the empire holds
check('the vault is out of a thief\'s reach', [$page('dave')['vault'], $page('dave')['held']], [9900, 0]);
$set(['vault_cap' => 10000]);
check('a deposit that does not fit says how much would', refusal(fn() => $lender->deposit($users['dave'], 200)),
    'The vault has room for 100 more, so you may put in at most 102.');
check('too small to pay its fee', refusal(fn() => $lender->deposit($users['dave'], 1)), 'That is too little to put in the vault: the fee would take all of it.');
$setCredits('dave', 500);
$fits = $lender->deposit($users['dave'], 102);
check('the largest that fits: 102 less a fee of 2 is 100', [$fits['result'], $credits('dave'), $account('dave')['vault']],
    [['fee' => 2, 'put' => 100, 'vault' => 10000], 398, 10000]);
check('a full vault', refusal(fn() => $lender->deposit($users['dave'], 100)), 'The vault is full.');
check('deposited notice', $notices('dave', 'deposited')[0]['params']['fee'] ?? null, 2);
$set(['vault' => false]);
check('vault off: nothing goes in', refusal(fn() => $lender->deposit($users['dave'], 100)), 'The vault is closed right now.');
$out = $lender->withdraw($users['dave'], 4000);
check('vault off: money still comes out, free', [$out['result'], $credits('dave'), $account('dave')['vault']], [['taken' => 4000, 'vault' => 6000], 4398, 6000]);
check('more than it holds', refusal(fn() => $lender->withdraw($users['dave'], 7000)), 'Your vault holds only 6,000.');
$all = $lender->withdraw($users['dave'], null);
check('take everything out', [$all['result'], $credits('dave'), $account('dave')['vault']], [['taken' => 6000, 'vault' => 0], 10398, 0]);
check('an empty vault', refusal(fn() => $lender->withdraw($users['dave'], null)), 'Your vault is empty.');
check('withdrawn notice', $notices('dave', 'withdrawn')[0]['params']['vault'] ?? null, 0);
check('dave\'s ledger', array_map(static fn(array $l): string => $l[0], $ledger('dave')), ['loan', 'interest', 'interest', 'repayment', 'interest', 'deposit', 'deposit',
    'withdrawal', 'withdrawal']);
$set(['vault' => true, 'vault_fee' => 0, 'vault_cap' => 20000]);
check('no fee at 0', $lender->deposit($users['dave'], 100)['result'], ['fee' => 0, 'put' => 100, 'vault' => 100]);
$set(['vault_fee' => 100]);


// ---- the ban ends three days after the collection, to the second
$clock->advance(3 * 86400 - 1);
check('one second before the ban ends', refusal(fn() => $lender->borrow($users['carol'], 100)) !== 'accepted', true);
$clock->advance(1);
check('when it ends she may borrow', [refusal(fn() => $lender->borrow($users['carol'], 100)), $account('carol')['owed']], ['accepted', 100]);
check('carol: a new loan, a new due date', $account('carol')['due_at'], T0 + WEEK + 3 * 86400 + WEEK);
// ---- the host's own limits: ten moves a player a day, and the score stands in where there is no net worth
$setWorth('frank', 0);
for ($i = 0; $i < 10; $i++) {
    $lender->deposit($users['frank'], 100);
}
check('frank: ten deposits of 100, each paying a fee of 1', [$credits('frank'), $account('frank')['vault']], [9000, 990]);
check('the eleventh move of the day', refusal(fn() => $lender->deposit($users['frank'], 100)), 'daily_limit');
$score = (int)$db->fetchValue('SELECT score FROM empires WHERE empire_id = :e', ['e' => $empires['frank']]);
check('no net worth: the score is the worth', [$page('frank')['worth'], $page('frank')['limit']], [$score, intdiv($score * 50, 100)]);
$clock->advance(86400);
check('a new day, a new count', refusal(fn() => $lender->deposit($users['frank'], 100)), 'accepted');

// ---- the game's own daily run reaches the module too, and adds the day's interest once
$before = $account('dave')['owed'];
$game->daily();
check('the real daily run adds interest to a loan', $account('dave')['owed'], $before + Rules::charge($before, 100));

// ---- the page
$visitor = $show(null);
$noEmpire = $show('erin');
$borrower = $show('dave');
check('page: a visitor and a player with no empire get words, no forms', [str_contains($visitor, 'You need an empire'), str_contains($noEmpire, '<form')], [true, false]);
check('page: dave sees the loan and vault forms and the ledger', [str_contains($borrower, '/m/moneylender/borrow'), str_contains($borrower, '/m/moneylender/repay'),
    str_contains($borrower, '/m/moneylender/deposit'), str_contains($borrower, '/m/moneylender/withdraw'), str_contains($borrower, 'name="csrf"'),
    str_contains($borrower, 'Latest dealings')], [true, true, true, true, true, true]);
check('page: bob is told when he may borrow again and gets no borrow form', [str_contains($banned, 'will not lend to you until'),
    str_contains($banned, '/m/moneylender/borrow')], [true, false]);
finish();
