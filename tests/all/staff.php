<?php

declare(strict_types=1);

/**
 * Checks for the staff list module (modules/all/staff) against a RealmForge checkout. First, with no database: its rules
 * (what a member and a contact may be, where an address links to), its manifest through the engine's own checker (for
 * each game family), and that its migrations touch only mod_staff_ tables. Then the module in a game on a throw-away
 * database: the list (add, change, remove, reorder, the account check), the menu links, and the public and admin pages
 * through the router, with the admin sign-in check and the form token check on every admin page. The database part
 * needs a MySQL or MariaDB server whose account may create databases named rf_test_*: set RF_TEST_DB_HOST,
 * RF_TEST_DB_PORT, RF_TEST_DB_USER and RF_TEST_DB_PASS. Without them it is skipped (and fails when RF_TEST_DB_REQUIRED
 * is set, as in CI).
 *
 *   php tests/all/staff.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 *
 * The module works in every family; only the empire family exists in the engine yet, so the game is a game of the empire
 * family (the Sovereign Stars ruleset), whose rulesets are in rulesets/empire.
 */
$usage = 'tests/all/staff.php';
$root = dirname(__DIR__, 2);
require dirname(__DIR__) . '/lib/check.php';
// Hold the output until the end: the pages set a status and a redirect, which PHP refuses once output has been sent
ob_start();
// A check lives in tests/<family>/ and its rulesets in rulesets/<family>/; this module's family folder is "all", which
// has no rulesets, so the game's rulesets come from the empire family
$dir = $argv[2] ?? "$root/rulesets/empire";
$modules = "$root/modules/all";
require "$modules/staff/Staff.php";

use RealmForge\Core\AdminAuth;
use RealmForge\Core\Clock;
use RealmForge\Core\Config;
use RealmForge\Core\Csrf;
use RealmForge\Core\Database;
use RealmForge\Core\Lang;
use RealmForge\Core\Modules;
use RealmForge\Core\PlayerAuth;
use RealmForge\Core\Router;
use RealmForge\Core\Session;
use RealmForge\Core\View;
use RealmForge\Core\Web;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\Game;
use RealmForge\Modules\Staff\Rules;
use RealmForge\Modules\Staff\Staff;
use RealmForge\Services\Migrator;
use RealmForge\Tests\DbTestCase;

// ---- the rules: what a member may be
check('clean', [Rules::clean("  Ada \n  Lovelace\t"), Rules::clean(''), Rules::clean(null), Rules::clean(['x'])], ['Ada Lovelace', '', '', '']);
[$ok, $why] = Rules::member(['name' => '  Ada  Lovelace ', 'role' => 'Administrator', 'kind' => 'player', 'contact' => 'ada']);
check('a good member is cleaned', [$ok, $why], [['name' => 'Ada Lovelace', 'role' => 'Administrator', 'kind' => 'player', 'contact' => 'ada'], []]);
check('a good address member', Rules::member(['name' => 'Bob', 'role' => 'Help desk', 'kind' => 'address', 'contact' => 'help@example.test'])[1], []);
$problems = static fn(array $change): int => count(Rules::member($change + ['name' => 'Ada', 'role' => 'Moderator', 'kind' => 'player', 'contact' => 'ada'])[1]);
check('a name is needed and is at most 60 characters', [$problems(['name' => '']), $problems(['name' => '   ']), $problems(['name' => str_repeat('a', 61)]),
    $problems(['name' => str_repeat('a', 60)])], [1, 1, 1, 0]);
check('a role is needed and is at most 60 characters', [$problems(['role' => '']), $problems(['role' => str_repeat('r', 61)]), $problems(['role' => 'Beta tester'])], [1, 1, 0]);
check('a control character is refused', [$problems(['name' => "A\x07da"]), $problems(['role' => "Mo\x07d"])], [1, 1]);
check('kind must be player or address', [$problems(['kind' => '']), $problems(['kind' => 'phone']), $problems(['kind' => ['player']])], [1, 1, 1]);
check('an account name', [$problems(['contact' => '']), $problems(['contact' => 'a']), $problems(['contact' => '<b>x</b>']), $problems(['contact' => 'Ada Lovelace']),
    $problems(['contact' => str_repeat('a', 25)])], [1, 1, 1, 0, 1]);
check('an address', [$problems(['kind' => 'address', 'contact' => 'help@example.test']), $problems(['kind' => 'address', 'contact' => 'https://example.test/help']),
    $problems(['kind' => 'address', 'contact' => 'Discord: ada']), $problems(['kind' => 'address', 'contact' => ''])], [0, 0, 1, 1]);
check('what is wrong is said in words', array_map(static fn(string $s): bool => strlen($s) > 15,
    Rules::member(['name' => '', 'role' => '', 'kind' => 'x', 'contact' => ''])[1]), [true, true, true]);
check('a refused member is null', Rules::member([])[0], null);

// An address links to mailto: or to an http(s) address; nothing else is ever a link
check('href of an email', Rules::href('address', 'help@example.test'), 'mailto:help@example.test');
check('href of http and https', [Rules::href('address', 'http://example.test/a?b=1'), Rules::href('address', 'HTTPS://Example.test/')],
    ['http://example.test/a?b=1', 'HTTPS://Example.test/']);
check('href refuses script and data addresses', [Rules::href('address', 'javascript:alert(1)'), Rules::href('address', 'data:text/html,x'),
    Rules::href('address', 'ftp://example.test/'), Rules::href('address', '//example.test/x'), Rules::href('address', '/m/staff'),
    Rules::href('address', 'https://'), Rules::href('address', 'https://exa mple.test/'), Rules::href('address', "https://example.test/\njavascript:x")],
    array_fill(0, 8, null));
check('href of a player or an empty or long contact', [Rules::href('player', 'ada'), Rules::href('address', ''),
    Rules::href('address', 'https://example.test/' . str_repeat('a', 200))], [null, null, null]);

// ---- the manifest, through the engine's own checker, for each family and for any ruleset
$clock = new Clock(1_800_000_000);
foreach (['empire', 'saga', 'traders'] as $family) {
    $list = new Modules(new Database([]), $clock, ['modules' => ['dir' => $modules, 'verify' => false]], $family, 'any_ruleset');
    check("manifest has no problems in the $family family", $list->manifest('staff')[1], []);
    check("not off for the $family family", $list->offReason('staff'), null);
}
$manifest = json_decode((string)file_get_contents("$modules/staff/module.json"), true);
check('manifest names the module', [$manifest['name'], $manifest['class'], $manifest['author'], $manifest['license'], $manifest['version']],
    ['staff', 'Staff', 'Dragonsys', 'CC BY-NC-SA 4.0', '0.1.1-dev']);
check('manifest works in every family and ruleset', [$manifest['families'], $manifest['rulesets']], [['*'], ['*']]);
check('manifest groups it under Community on the admin\'s Modules page', $manifest['category'] ?? null, 'Community');
check('manifest uses module API 2 (footer links, the choice setting) and needs no ruleset entry',
    [$manifest['api'], array_key_exists('needs_ruleset_entry', $manifest)], [2, false]);
check('manifest hooks: the top bar, the footer and the admin menu', array_map(static fn(array $h): string => $h['hook'] . '>' . $h['method'], $manifest['hooks']),
    ['nav.links>menuLink', 'footer.links>footerLink', 'admin.menu>adminLink']);
check('each hook method exists', array_map(static fn(array $h): bool => method_exists(Staff::class, $h['method']), $manifest['hooks']), [true, true, true]);
check('the link setting is a choice of top bar, footer or none, footer by default',
    [$manifest['settings']['link']['type'], array_keys($manifest['settings']['link']['options']), $manifest['settings']['link']['default']],
    ['choice', ['header', 'footer', 'none'], 'footer']);
$files = ['Staff.php', 'Rules.php', 'README.md', 'migrations/0001_staff.sql', 'views/staff.php', 'views/admin/staff.php', 'views/admin/staff_edit.php',
    'views/admin/staff_form.php'];
check('every file the module needs is there', array_map(static fn(string $f): bool => is_file("$modules/staff/$f"), $files), array_fill(0, count($files), true));

// ---- migrations: only the module's own tables (mod_staff_...), checked the way the engine checks them
$statements = [];
foreach (glob("$modules/staff/migrations/*.sql") ?: [] as $file) {
    array_push($statements, ...Migrator::statements((string)file_get_contents($file)));
}
check('migrations hold statements', count($statements) > 0, true);
check('each statement is allowed, and touches only mod_staff_', array_map(static fn(string $sql): ?string => Modules::statementProblem('staff', $sql), $statements),
    array_fill(0, count($statements), null));
check('every table it creates is mod_staff_...', array_values(array_unique(array_map(static fn(string $sql): bool => preg_match('/^\s*CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?(\w+)`?/i', $sql, $m) === 1
    && str_starts_with($m[1], 'mod_staff_'), $statements))), [true]);
check('the checker would refuse a table of the engine', [Modules::statementProblem('staff', 'DROP TABLE users') !== null,
    Modules::statementProblem('staff', 'DELETE FROM mod_other_x') !== null, Modules::statementProblem('staff', 'CREATE TABLE mod_staff_x (a INT)')], [true, true, null]);

// ---- the page's messages link is the one the module hands it (a ruleset may move /messages, RealmForge 0.6's paths)
$listed = (new View([], "$modules/staff/views"))->render('staff', ['title' => 'Staff', 'intro' => '', 'canMessage' => true, 'messagesUrl' => '/notes',
    'members' => [['name' => 'Ada', 'role' => 'Admin', 'contact_kind' => 'player', 'contact' => 'ada', 'href' => null]]], null);
check('page: the messages link is at the ruleset\'s path for it', [str_contains($listed, 'href="/notes"'), str_contains($listed, '"/messages"')], [true, false]);

// ---- the module in a game, on a throw-away database
foreach (['TestCase', 'DbTestCase'] as $helper) {
    if (!is_file("$engine/tests/php/$helper.php")) {
        echo "skipped: this engine has no tests/php/$helper.php to build a test database with\n";
        finish();
    }
    require_once "$engine/tests/php/$helper.php";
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
$config['modules'] = ['dir' => $modules, 'verify' => false];
$db = new Database($config);
// the engine's own ruleset builds the schema: hearthvale from 0.7, demo before it
$schemaKey = is_dir("$engine/rulesets/hearthvale") ? 'hearthvale' : 'demo';
check('test database built', (new Migrator($db, $schemaKey))->migrate()['success'], true);

$game = new Game($db, EmpireFamily::ruleset('sovereign', $dir), $config, $clock);
foreach (['alice', 'bob', 'Carol Jones'] as $who) {
    $game->players->register($who, str_replace(' ', '', $who) . '@example.test', 'password-123');
}

$moduleList = new Modules($db, $clock, $config, 'empire', 'sovereign');
$moduleList->install('staff');
$moduleList->enable('staff');
check('the table exists and is empty', (int)$db->fetchValue('SELECT COUNT(*) FROM mod_staff_members'), 0);
check('the migration is recorded', (int)$db->fetchValue("SELECT COUNT(*) FROM schema_migrations WHERE name = 'module/staff/0001_staff'"), 1);
$loaded = $moduleList->boot($game);
$staff = $loaded['staff'] ?? null;
check('module loaded', $staff !== null, true);
if ($staff === null) {
    finish();
}
$order = static fn(): array => array_column($staff->members(), 'name');

// ---- the list
check('an empty list', [$staff->count(), $staff->members()], [0, []]);
[$ada, $e1] = $staff->add(['name' => 'Ada', 'role' => 'Administrator', 'kind' => 'player', 'contact' => 'ALICE']);
[$bo, $e2] = $staff->add(['name' => 'Bo', 'role' => 'Moderator', 'kind' => 'address', 'contact' => 'bo@example.test']);
[$cy, $e3] = $staff->add(['name' => 'Cy', 'role' => 'Moderator', 'kind' => 'address', 'contact' => 'https://example.test/cy']);
check('three people added', [is_int($ada) && is_int($bo) && is_int($cy), $e1, $e2, $e3], [true, [], [], []]);
check('they keep the order they were added in', $order(), ['Ada', 'Bo', 'Cy']);
check('a player contact is written as the account is', $staff->member($ada)['contact'], 'alice');
check('places are 1, 2, 3', array_column($staff->members(), 'sort_order'), [1, 2, 3]);
check('a player with no such account is refused', $staff->add(['name' => 'Dee', 'role' => 'Mod', 'kind' => 'player', 'contact' => 'nobody']),
    [null, ['No player has the account name "nobody".']]);
check('a bad member is refused with its reasons', count($staff->add(['name' => '', 'role' => '', 'kind' => 'address', 'contact' => 'javascript:alert(1)'])[1]), 3);
check('refusals changed nothing', $order(), ['Ada', 'Bo', 'Cy']);
[$eve] = $staff->add(['name' => '<b>Eve</b> & co', 'role' => '"Mod"', 'kind' => 'address', 'contact' => 'eve@example.test']);
check('a name with markup is kept as typed (the pages escape it)', $staff->member($eve)['name'], '<b>Eve</b> & co');
$staff->remove($eve);

check('change a person: the place stays', [$staff->update($bo, ['name' => 'Bo B', 'role' => 'Support', 'kind' => 'player', 'contact' => 'bob']),
    $staff->member($bo)['name'], $staff->member($bo)['role'], $staff->member($bo)['contact_kind'], $staff->member($bo)['contact'], $order()],
    [[], 'Bo B', 'Support', 'player', 'bob', ['Ada', 'Bo B', 'Cy']]);
check('a bad change is refused and keeps the old values', [count($staff->update($bo, ['name' => 'Bo', 'role' => '', 'kind' => 'player', 'contact' => 'bob'])),
    $staff->member($bo)['name']], [1, 'Bo B']);
check('changing one who is not on the list', $staff->update(999999, ['name' => 'X', 'role' => 'Y', 'kind' => 'player', 'contact' => 'bob']),
    ['There is no such person on the list.']);

check('move down', [$staff->move($ada, 'down'), $order()], [true, ['Bo B', 'Ada', 'Cy']]);
check('move up', [$staff->move($cy, 'up'), $order()], [true, ['Bo B', 'Cy', 'Ada']]);
check('places stay 1, 2, 3', array_column($staff->members(), 'sort_order'), [1, 2, 3]);
check('the first cannot move up and the last cannot move down', [$staff->move($bo, 'up'), $staff->move($ada, 'down'), $order()], [false, false, ['Bo B', 'Cy', 'Ada']]);
check('a bad direction or an unknown person', [$staff->move($bo, 'sideways'), $staff->move(999999, 'up')], [false, false]);
check('remove one', [$staff->remove($cy), $staff->remove($cy), $order()], [true, false, ['Bo B', 'Ada']]);
$staff->add(['name' => 'Dee', 'role' => 'Moderator', 'kind' => 'address', 'contact' => 'dee@example.test']);
check('a new person goes last', $order(), ['Bo B', 'Ada', 'Dee']);

// A full list takes no more
$db->execute('DELETE FROM mod_staff_members');
for ($i = 1; $i <= Rules::MAX_MEMBERS; $i++) {
    $staff->add(['name' => "Person $i", 'role' => 'Helper', 'kind' => 'address', 'contact' => "p$i@example.test"]);
}
check('the list holds 100 and no more', [$staff->count(), $staff->add(['name' => 'One more', 'role' => 'Helper', 'kind' => 'address', 'contact' => 'x@example.test'])[0]],
    [Rules::MAX_MEMBERS, null]);
$db->execute('DELETE FROM mod_staff_members');

// ---- the menus: the link setting puts the page's link in the top bar, the footer, or nowhere
$links = static fn(): array => [$staff->menuLink([], []), $staff->footerLink([], [])];
$linkTo = static fn(string $link, string $title = 'The team'): array =>
    $moduleList->saveSettings('staff', ['title' => $title, 'intro' => '', 'link' => $link]);
check('no link in the footer while the list is empty', $staff->footerLink([['/x', 'X']], ['player' => null]), [['/x', 'X']]);
$staff->add(['name' => 'Ada', 'role' => 'Administrator', 'kind' => 'player', 'contact' => 'alice']);
check('by default the link is in the footer once someone is on the list, and not in the top bar',
    [$staff->footerLink([['/x', 'X']], ['player' => null]), $staff->menuLink([['/x', 'X']], ['player' => null])],
    [[['/x', 'X'], ['/m/staff', 'Staff']], [['/x', 'X']]]);
check('the footer link is for visitors too', $staff->footerLink([], []), [['/m/staff', 'Staff']]);
check('Top bar moves the link to the top bar, renamed by the title', [$linkTo('header'), $links()], [[], [[['/m/staff', 'The team']], []]]);
check('No link takes it out of both', [$linkTo('none'), $links()], [[], [[], []]]);
check('a value outside the choices is refused and the saved one stays', [$linkTo('sidebar') !== [], $links()], [true, [[], []]]);
check('Footer puts it back in the footer', [$linkTo('footer'), $links()], [[], [[], [['/m/staff', 'The team']]]]);
check('the admin menu has the admin page', $staff->adminLink([['/x', 'X']]), [['/x', 'X'], ['/m/staff/admin', 'Staff']]);
check('the links through the game\'s hooks', [$game->hooks->apply('nav.links', [], ['player' => null]),
    $game->hooks->apply('footer.links', [], ['player' => null]), $game->hooks->apply('admin.menu', [])],
    [[], [['/m/staff', 'The team']], [['/m/staff/admin', 'Staff']]]);
$moduleList->saveSettings('staff', ['title' => 'The team', 'intro' => 'We answer within a day.', 'link' => 'footer']);

// ---- the pages, through the router, as a visitor and as the admin
$session = new Session();
$csrf = new Csrf($session);
$lang = new Lang('sovereign');
$view = new View(['config' => $config, 'csrf' => $csrf, 'ruleset' => ['key' => 'sovereign', 'name' => 'Sovereign Stars'], 'gameName' => 'Sovereign Stars',
    'admin' => false, 'lang' => $lang, 'player' => null, 'gameOpen' => true, 'announcements' => [], 'adminLinks' => [['/m/staff/admin', 'Staff']],
    'moduleLinks' => [], 'hasMap' => false], null);
$web = new Web($view, $csrf, $session, $lang, new PlayerAuth($session, $game->players), $config);
$router = new Router();
$moduleList->routes($loaded, $router, $web);
$adminAuth = new AdminAuth($session, $config);

/**
 * Run a request through the module's routes: the status and the page (a redirect is a 303 with no page).
 * @param array<string,string> $post
 * @return array{0:int,1:string}
 */
$request = static function (string $method, string $uri, array $post = []) use ($router): array {
    $_POST = $post;
    http_response_code(200);
    $found = $router->match($method, $uri);
    if ($found['status'] !== 200) {
        return [$found['status'], ''];
    }
    $page = ($found['handler'])(...($found['params'] ?? []));
    return [http_response_code(), (string)$page];
};
$token = static fn(array $post = []): array => $post + [Csrf::FIELD => $csrf->token()];

$db->execute('DELETE FROM mod_staff_members');
[$ada] = $staff->add(['name' => 'Ada <i>', 'role' => 'Administrator', 'kind' => 'player', 'contact' => 'alice']);
[$bo] = $staff->add(['name' => 'Bo "B"', 'role' => 'Moderator', 'kind' => 'address', 'contact' => 'bo@example.test']);
$staff->add(['name' => 'Cy', 'role' => 'Support & more', 'kind' => 'address', 'contact' => 'https://example.test/cy?a=1&b=2']);
[$dee] = $staff->add(['name' => 'Dee', 'role' => 'Helper', 'kind' => 'player', 'contact' => 'carol jones']);

[$status, $public] = $request('GET', '/m/staff');
check('the public page is open to a visitor', $status, 200);
check('page: title, intro and the whole list inside a card', [str_contains($public, '<h1>The team</h1>'), str_contains($public, 'We answer within a day.'),
    str_contains($public, '<section class="card">'), substr_count($public, '<tr>') - 1], [true, true, true, 4]);
check('page: everything is escaped', [str_contains($public, 'Ada &lt;i&gt;'), str_contains($public, 'Bo &quot;B&quot;'), str_contains($public, 'Support &amp; more'),
    str_contains($public, '<i>'), str_contains($public, 'Ada <i>')], [true, true, true, false, false]);
check('page: an email links to mailto:, a web link to itself, with the ampersand escaped', [str_contains($public, 'href="mailto:bo@example.test"'),
    str_contains($public, 'href="https://example.test/cy?a=1&amp;b=2"'), str_contains($public, 'rel="noopener noreferrer"')], [true, true, true]);
check('page: an in-game contact names the account, as the account is written', [str_contains($public, 'In-game message to <strong>alice</strong>'),
    str_contains($public, 'In-game message to <strong>Carol Jones</strong>')], [true, true]);
check('page: no messages link for a visitor who is not signed in', str_contains($public, 'href="/messages"'), false);
$web->players->signIn((int)$db->fetchValue("SELECT user_id FROM users WHERE username = 'bob'"));
[, $signedIn] = $request('GET', '/m/staff');
check('page: a signed-in player is pointed to the messages page where the game has messages', str_contains($signedIn, 'href="/messages"'),
    $game->messages->playersAllowed());
$web->players->signOut();
check('page: in the list\'s order', [strpos($public, 'Ada &lt;i&gt;') < strpos($public, 'Bo &quot;B&quot;'), strpos($public, 'Bo &quot;B&quot;') < strpos($public, 'Cy'),
    strpos($public, 'Cy') < strpos($public, 'Dee')], [true, true, true]);
check('page: no admin controls and no player data beyond what was entered', [str_contains($public, '/m/staff/admin'), str_contains($public, 'alice@example.test'),
    str_contains($public, 'bob@example.test'), str_contains($public, 'CarolJones@example.test')], [false, false, false, false]);

// The admin pages, signed out: every one goes to the admin sign-in and shows nothing
check('not signed in as admin', $adminAuth->isAuthenticated(), false);
$before = $order();
$sent = $token(['name' => 'Mallory', 'role' => 'Admin', 'kind' => 'address', 'contact' => 'm@example.test']);
check('signed out: each admin page redirects and shows nothing', [
    $request('GET', '/m/staff/admin'),
    $request('GET', "/m/staff/admin/$ada"),
    $request('POST', '/m/staff/admin', $sent),
    $request('POST', "/m/staff/admin/$ada", $sent),
    $request('POST', "/m/staff/admin/$ada/delete", $token()),
    $request('POST', "/m/staff/admin/$ada/move", $token(['direction' => 'down'])),
], array_fill(0, 6, [303, '']));
check('signed out: nothing changed', [$order(), $staff->member($ada)['name']], [$before, 'Ada <i>']);

// Signed in as the admin
$adminAuth->signIn();
check('signed in as admin', $adminAuth->isAuthenticated(), true);
[$status, $admin] = $request('GET', '/m/staff/admin');
check('the admin page shows', $status, 200);
check('admin page: the admin menu, the list, the add form with its form tokens', [str_contains($admin, 'class="admin-nav"'),
    str_contains($admin, '<h1>Staff list</h1>'), str_contains($admin, 'Ada &lt;i&gt;'), str_contains($admin, 'name="' . Csrf::FIELD . '"'),
    str_contains($admin, 'name="_once"'), str_contains($admin, 'action="/m/staff/admin"')], array_fill(0, 6, true));
check('admin page: every form carries the token (the add form, then 2 or 3 buttons for each of 4 people)',
    [substr_count($admin, 'name="' . Csrf::FIELD . '"'), substr_count($admin, '<form ')], [1 + 2 + 3 + 3 + 2, 1 + 2 + 3 + 3 + 2]);
check('admin page: the first has no Up, the last no Down', [str_contains($admin, 'aria-label="Move up: Ada &lt;i&gt;"'), str_contains($admin, 'aria-label="Move down: Ada &lt;i&gt;"'),
    str_contains($admin, 'aria-label="Move down: Dee"'), str_contains($admin, 'aria-label="Move up: Dee"')], [false, true, false, true]);
check('admin page: nothing is unescaped', [str_contains($admin, '<i>'), str_contains($admin, 'Bo "B"')], [false, false]);

// A form with no token, or a wrong one, does nothing, even for the admin
$plain = ['name' => 'Mallory', 'role' => 'Admin', 'kind' => 'address', 'contact' => 'm@example.test'];
check('no token: each form goes back to the list', [
    $request('POST', '/m/staff/admin', $plain),
    $request('POST', "/m/staff/admin/$ada/delete"),
    $request('POST', "/m/staff/admin/$ada/move", ['direction' => 'down']),
    $request('POST', "/m/staff/admin/$ada", [Csrf::FIELD => 'wrong'] + $plain),
], array_fill(0, 4, [303, '']));
check('no token: nothing changed', [$order(), $staff->member($ada)['name']], [$before, 'Ada <i>']);
check('no token: the admin is told', $session->takeFlash()['kind'] ?? null, 'error');

// Add
check('add: redirects to the list', $request('POST', '/m/staff/admin', $token(['name' => ' Eli ', 'role' => 'Moderator', 'kind' => 'address', 'contact' => 'eli@example.test'])), [303, '']);
check('add: the person is last, and the admin is told', [$order(), $session->takeFlash()['message'] ?? null], [[...$before, 'Eli'], 'Added Eli to the list.']);
$refused = $request('POST', '/m/staff/admin', $token(['name' => '<script>x</script>', 'role' => '', 'kind' => 'address', 'contact' => 'javascript:alert(1)']));
check('add: a refused form shows the page again with what was typed, escaped, and the reasons', [$refused[0], str_contains($refused[1], '&lt;script&gt;x&lt;/script&gt;'),
    str_contains($refused[1], '<script>'), str_contains($refused[1], 'class="notice error"'), count($order())], [422, true, false, true, 5]);
check('add: a missing account is refused', $request('POST', '/m/staff/admin', $token(['name' => 'Fay', 'role' => 'Mod', 'kind' => 'player', 'contact' => 'nobody']))[0], 422);

// Edit
[$status, $edit] = $request('GET', "/m/staff/admin/$bo");
check('edit page shows the person, escaped, with a token and the old values', [$status, str_contains($edit, 'value="Bo &quot;B&quot;"'),
    str_contains($edit, 'value="bo@example.test"'), str_contains($edit, 'name="' . Csrf::FIELD . '"'), str_contains($edit, 'class="admin-nav"')], [200, true, true, true, true]);
check('edit: an unknown or bad id is not found', [$request('GET', '/m/staff/admin/999999')[0], $request('GET', '/m/staff/admin/abc')[0],
    $request('POST', '/m/staff/admin/999999', $token($plain))[0]], [404, 404, 404]);
check('save: redirects and changes the person', [$request('POST', "/m/staff/admin/$bo", $token(['name' => 'Bo', 'role' => 'Head moderator', 'kind' => 'address', 'contact' => 'bo@example.test'])),
    $staff->member($bo)['name'], $staff->member($bo)['role']], [[303, ''], 'Bo', 'Head moderator']);
$badSave = $request('POST', "/m/staff/admin/$bo", $token(['name' => 'Bo', 'role' => 'Head moderator', 'kind' => 'address', 'contact' => 'not an address']));
check('save: a bad change shows the form again with the reason and keeps the person', [$badSave[0], str_contains($badSave[1], 'value="not an address"'),
    $staff->member($bo)['contact']], [422, true, 'bo@example.test']);
$session->takeFlash();

// Move and remove
check('move: down and up', [$request('POST', "/m/staff/admin/$ada/move", $token(['direction' => 'down'])), $order()[1],
    $request('POST', "/m/staff/admin/$ada/move", $token(['direction' => 'up'])), $order()[0]], [[303, ''], 'Ada <i>', [303, ''], 'Ada <i>']);
check('move: the first cannot go up, and is told so', [$request('POST', "/m/staff/admin/$ada/move", $token(['direction' => 'up'])), $session->takeFlash()['kind'] ?? null,
    $order()[0]], [[303, ''], 'error', 'Ada <i>']);
$request('POST', "/m/staff/admin/$bo/move", $token(['direction' => 'down']));
check('move: Bo went below Cy', array_slice($order(), 0, 3), ['Ada <i>', 'Cy', 'Bo']);
check('remove', [$request('POST', "/m/staff/admin/$dee/delete", $token()), $staff->member($dee), $session->takeFlash()['message'] ?? null],
    [[303, ''], null, 'Removed Dee from the list.']);
check('remove: twice says so', [$request('POST', "/m/staff/admin/$dee/delete", $token()), $session->takeFlash()['kind'] ?? null], [[303, ''], 'error']);
check('a GET cannot change anything, and other methods are refused', [$request('GET', "/m/staff/admin/$ada/delete")[0], $request('GET', "/m/staff/admin/$ada/move")[0],
    $request('PUT', '/m/staff/admin')[0]], [405, 405, 405]);

// The admin's sign-in ends: the pages are shut again
$adminAuth->logout();
check('signed out again: the admin page redirects', $request('GET', '/m/staff/admin'), [303, '']);
check('the public page still works', $request('GET', '/m/staff')[0], 200);

// An empty list says so
$db->execute('DELETE FROM mod_staff_members');
check('an empty list says so', str_contains($request('GET', '/m/staff')[1], 'No staff are listed yet.'), true);

// Remove the module and drop its table
$moduleList->disable('staff');
$moduleList->uninstall('staff', false);
check('removing the module drops its table', (int)$db->fetchValue("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :d AND table_name = 'mod_staff_members'", ['d' => $name]), 0);

finish();
