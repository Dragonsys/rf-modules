<?php

declare(strict_types=1);

/**
 * What every package check shares: the engine path from the command line, the engine's autoloader, and check(),
 * which prints one line per check and counts the failures in $fail. A check file sets $usage (its own path,
 * tests/<family>/<key>.php) and requires this.
 */
if (!isset($argv[1])) {
    fwrite(STDERR, "Usage: php $usage <path to realmforge> [<rulesets folder>]\n");
    exit(2);
}
$engine = $argv[1];
// A check lives in tests/<family>/ and its ruleset in rulesets/<family>/<key>/.
$dir = $argv[2] ?? dirname(__DIR__, 2) . '/rulesets/' . basename(dirname($usage));
require "$engine/src/autoload.php";
$fail = 0;

function check(string $what, mixed $got, mixed $want): void
{
    global $fail;
    $ok = is_float($want) ? abs($got - $want) < 1e-9 : $got === $want;
    if (!$ok) {
        $fail++;
    }
    printf("%s %s: got %s, want %s\n", $ok ? 'ok  ' : 'FAIL', $what, json_encode($got), json_encode($want));
}

/** Prints the result and ends the run: exit 1 if any check failed. */
function finish(): never
{
    global $fail;
    echo $fail ? "$fail FAILED\n" : "all passed\n";
    exit($fail ? 1 : 0);
}

/**
 * The placeholders in a ruleset's wording that the engine never fills: for each line that overrides one of the
 * engine's own (lang/engine/en.php), every {name} must also be in the engine's line, since those are the ones it
 * passes. Lines of the ruleset's own events aren't checked here. An engine line's {a_name} or {A_name} (RealmForge 0.4:
 * the name with "a" or "an" before it) passes name too.
 *
 * @return list<string> "key: {name}" for each placeholder the engine doesn't pass
 */
function unfilledPlaceholders(string $engine, string $rulesetLang): array
{
    $theirs = require "$engine/lang/engine/en.php";
    $ours = require $rulesetLang;
    $names = static fn(string $line): array => preg_match_all('/\{(?:[aA]_)?([a-z_]+)\}/', $line, $m) ? $m[1] : [];
    $out = [];
    foreach ($ours as $key => $line) {
        if (!isset($theirs[$key])) {
            continue;
        }
        foreach (array_diff($names($line), $names($theirs[$key])) as $name) {
            $out[] = "$key: {{$name}}";
        }
    }
    return $out;
}

/**
 * The engine's lines that speak of a realm (lang/engine/en.php) and that a ruleset leaves as they are, for a game whose
 * players don't rule a realm. From RealmForge 0.7 (#369) every such line on the Empire pages is a key a ruleset can
 * reword, so a new one in the engine shows up here too.
 *
 * @return list<string> the keys still worded with "realm"
 */
function realmLinesLeft(string $engine, string $rulesetLang): array
{
    $theirs = require "$engine/lang/engine/en.php";
    $ours = require $rulesetLang;
    $out = [];
    foreach ($theirs as $key => $line) {
        if (preg_match('/\\brealms?\\b/i', $ours[$key] ?? $line)) {
            $out[] = $key;
        }
    }
    return $out;
}

/**
 * Where a ruleset's standing modifiers come from must add up: for every modifier any source lists, its parts multiply
 * to modifier() (or, for a bonus, a `+` name, add up to bonus()). Use a state with no timed effects or treaties, whose
 * parts the engine lists itself.
 *
 * @return array{0:list<string>,1:list<string>}|null the rule keys listed (sorted) and each modifier whose parts don't
 *     add up, or null on an engine without modifierSources() (before 0.3.0)
 */
function sourcesAddUp(object $ruleset, object $state): ?array
{
    if (!method_exists(\RealmForge\Rulesets\RulesetInterface::class, 'modifierSources')) {
        return null;
    }
    $parts = [];
    $rules = [];
    foreach ($ruleset->modifierSources($state) as $src) {
        if ($src['kind'] === 'rule') {
            $rules[] = $src['key'];
        }
        foreach ($src['modifiers'] as $name => $value) {
            $parts[(string)$name][] = (float)$value;
        }
    }
    $wrong = [];
    foreach ($parts as $name => $values) {
        $name = (string)$name;
        $bonus = str_starts_with($name, '+');
        $got = $bonus ? array_sum($values) : array_product($values);
        $want = $bonus ? $ruleset->bonus($state, $name) : $ruleset->modifier($state, $name);
        if (abs($got - $want) > 1e-9) {
            $wrong[] = "$name: parts $got, total $want";
        }
    }
    sort($rules);
    return [$rules, $wrong];
}

/**
 * Each round modifier the engine would offer for the ruleset (RealmForge 0.4), applied alone: the ruleset still loads,
 * and a state of the modified ruleset plays a day. A built-in the engine leaves out for the ruleset is skipped.
 *
 * @param array<string,mixed> $choices the choices newEmpire() needs (a race, say)
 * @return array<string,string>|null each modifier key that broke, with why, or null on an engine without round
 *     modifiers (before 0.4.0)
 */
function roundModifiersWork(object $ruleset, array $choices = []): ?array
{
    if (!method_exists(\RealmForge\Rulesets\RulesetInterface::class, 'withRoundModifiers')) {
        return null;
    }
    $broke = [];
    foreach ($ruleset->roundModifiers() as $key => $def) {
        try {
            $ruleset->chooseRoundModifiers([$key]);
        } catch (\RealmForge\Rulesets\InvalidRoundModifiers $e) {
            if ($def['builtin']) {
                continue;
            }
            $broke[$key] = $e->getMessage();
            continue;
        }
        try {
            $modified = $ruleset->withRoundModifiers([$key]);
            $modified->tick($modified->newEmpire($choices), new \RealmForge\Engine\TickContext());
        } catch (\Throwable $e) {
            $broke[$key] = $e->getMessage();
        }
    }
    return $broke;
}

/**
 * The ruleset's own names for the things and pages the engine names (RealmForge 0.4): each term and page reads as
 * given, and no line of the engine's wording is left with a {term.x}, {Term.x}, {a_term.x}, {A_term.x} or {page.x}.
 *
 * @param array<string,string> $want 'term.<name>' or 'page.<key>' => what it should read
 * @return list<string>|null each name that reads otherwise and each engine line left unfilled, or null on an engine
 *     without these names (before 0.4.0)
 */
function namesWork(string $engine, string $key, string $rulesetLang, array $want): ?array
{
    if (!method_exists(\RealmForge\Core\Lang::class, 'term')) {
        return null;
    }
    $tmp = sys_get_temp_dir() . '/rf-names-' . getmypid();
    @mkdir("$tmp/engine", 0777, true);
    @mkdir("$tmp/$key", 0777, true);
    copy("$engine/lang/engine/en.php", "$tmp/engine/en.php");
    copy($rulesetLang, "$tmp/$key/en.php");
    $lang = new \RealmForge\Core\Lang($key, 'en', $tmp);
    $out = [];
    foreach ($want as $name => $text) {
        [$kind, $k] = explode('.', $name, 2);
        $got = $kind === 'term' ? $lang->term($k) : $lang->page($k);
        if ($got !== $text) {
            $out[] = "$name: $got";
        }
    }
    foreach (require "$engine/lang/engine/en.php" as $line => $text) {
        // a counted word ({term.acre:acres}, RealmForge 0.5) needs its count: give each such parameter one
        $counts = preg_match_all('/\{term\.[a-z_]+:([a-z_]+)\}/', $text, $m) ? array_fill_keys($m[1], 1) : [];
        if (preg_match('/\{(?:[aA]_)?[tT]erm\.|\{page\./', $lang->t($line, $counts)) === 1) {
            $out[] = "unfilled: $line";
        }
    }
    array_map('unlink', ["$tmp/engine/en.php", "$tmp/$key/en.php"]);
    @rmdir("$tmp/engine");
    @rmdir("$tmp/$key");
    @rmdir($tmp);
    return $out;
}

/** The WCAG 2 contrast ratio of two #rrggbb colours, from 1 (the same) to 21 (black on white). */
function contrastRatio(string $a, string $b): float
{
    $luminance = static function (string $hex): float {
        $c = array_map(static fn(string $h): float => hexdec($h) / 255, str_split(substr($hex, 1), 2));
        $c = array_map(static fn(float $v): float => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };
    [$x, $y] = [$luminance($a), $luminance($b)];
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

/**
 * What is wrong with a ruleset's colour themes (RealmForge 0.4): each theme must set all nine colours, with the font and
 * default given as "key:font key:font / default", have a name in the ruleset's lang file, and draw its text, muted,
 * accent, ok, bad and warn colours at 4.5:1 or better on both its page and its panels. Empty before 0.4, where a
 * ruleset has no themes for the engine to read.
 *
 * @return list<string>
 */
function themeProblems(object $ruleset, string $rulesetLang, string $want): array
{
    if (!method_exists($ruleset, 'theme') || !class_exists(\RealmForge\Core\Themes::class)) {
        return [];
    }
    $lang = require $rulesetLang;
    $theme = $ruleset->theme();
    $themes = new \RealmForge\Core\Themes($theme);
    $got = [];
    $out = [];
    foreach ($theme['themes'] as $key => $def) {
        $font = $def['font'] ?? $theme['base']['font'];
        $got[] = "$key:$font";
        if (count($def['colors']) !== 9) {
            $out[] = "$key has " . count($def['colors']) . ' of the 9 colours';
        }
        if (!isset($lang["theme.$key"])) {
            $out[] = "$key has no name (theme.$key)";
        }
        // every colour that text is drawn in must read at 4.5:1 (WCAG AA) on the page and on the panels
        foreach (['text', 'muted', 'accent', 'ok', 'bad', 'warn'] as $colour) {
            foreach (['bg', 'panel'] as $ground) {
                $ratio = contrastRatio($def['colors'][$colour] ?? '#000000', $def['colors'][$ground] ?? '#ffffff');
                if ($ratio < 4.5) {
                    $out[] = sprintf('%s.%s on %s reads at only %.2f:1', $key, $colour, $ground, $ratio);
                }
            }
        }
    }
    $summary = implode(' ', $got) . ' / ' . $themes->defaultKey();
    return $summary === $want ? $out : [...$out, "themes are $summary"];
}

/**
 * The column headings of the engine's rankings table (src/Views/partials/ranking_table.php) as a ruleset's players see
 * it: its `rankings.hide` and its wording, one row with the ruleset's own ranking columns. Null on an engine without
 * hidden columns (before RealmForge 0.5.0).
 *
 * @param array<string, int|float> $columns the ruleset's own ranking columns, by key
 * @return ?list<string>
 */
function rankingHeadings(object $ruleset, \RealmForge\Core\View $view, array $columns): ?array
{
    if (!method_exists($ruleset, 'rankingsHide')) {
        return null;
    }
    $row = ['rank' => 1, 'name' => 'First', 'race' => null, 'land' => 0, 'population' => 0, 'columns' => $columns, 'score' => 1];
    $html = $view->render('partials/ranking_table', ['rows' => [$row], 'hideColumns' => $ruleset->rankingsHide()], null);
    preg_match_all('#<th[^>]*>(.*?)</th>#s', $html, $m);
    return array_map(static fn(string $h): string => html_entity_decode(strip_tags($h)), $m[1]);
}

/**
 * The checks of a ruleset's pictures (RealmForge 0.5): the files are all there and keep to the engine's limits, the logo,
 * banner and favicon are named, and every unit, op, attack, resource and land type has one. Skipped on an engine with no
 * pictures.
 */
function pictureChecks(object $ruleset, string $key, string $dir, array $sections = []): void
{
    if (!class_exists(\RealmForge\Core\Images::class) || !method_exists($ruleset, 'images')) {
        return;
    }
    $img = $ruleset->images();
    check('the pictures are all there, within the limits', \RealmForge\Core\Images::warnings($key, $img, $dir), []);
    check('the logo, banner and favicon', [$img['logo'], $img['banner'], $img['favicon']], ['logo.webp', 'banner.webp', 'favicon.png']);
    $sections += ['units' => 'units', 'ops' => 'ops', 'attack_types' => 'attackTypes', 'resources' => 'resources',
        'land_types' => 'landTypes'];
    check('a picture for every key', array_map(static fn (string $s): array => array_keys($img[$s]), array_keys($sections)),
        array_map(static fn (string $m): array => array_keys($ruleset->$m()), array_values($sections)));
}

/**
 * The rulesets a server may take on, and what is wrong with the rest (Rulesets::offered()). Engines before 0.7 also ask
 * whether the files match a tested version, which these checks turn off; from 0.7 only the folder counts.
 * @return array{0:array<string,array<string,mixed>>,1:array<string,list<string>>}
 */
function offeredRulesets(string $dir): array
{
    $old = (new ReflectionMethod(\RealmForge\Core\Rulesets::class, 'offered'))->getNumberOfParameters() > 1;
    return $old ? \RealmForge\Core\Rulesets::offered(false, [], $dir) : \RealmForge\Core\Rulesets::offered($dir);
}

/** The key of the engine's own ruleset, which builds the test database's schema: hearthvale from 0.7, demo before. */
function schemaKey(string $engine): string
{
    return is_dir("$engine/rulesets/hearthvale") ? 'hearthvale' : 'demo';
}

/**
 * A throw-away game database for a module's checks, built with the engine's own schema, kept away from the engine
 * checkout's local settings and dropped when the run ends. With no test database set up, the run ends here as skipped.
 * $extra goes over the loaded config (a modules folder, say). Needs the engine's tests/php/DbTestCase.php loaded.
 * @param array<string,mixed> $extra
 * @return array{0:array<string,mixed>,1:\RealmForge\Core\Database} the config and the database
 */
function testDatabase(string $engine, string $ruleset, array $extra = []): array
{
    $server = \RealmForge\Tests\DbTestCase::serverSettings();
    $name = $server === null ? ['skip' => 'database checks need RF_TEST_DB_USER (and RF_TEST_DB_HOST, RF_TEST_DB_PORT, RF_TEST_DB_PASS)']
        : \RealmForge\Tests\DbTestCase::createDatabase();
    if (is_array($name)) {
        echo 'skipped: ' . $name['skip'] . "\n";
        if (getenv('RF_TEST_DB_REQUIRED') !== false) {
            check('a test database is available (RF_TEST_DB_REQUIRED is set)', false, true);
        }
        finish();
    }
    register_shutdown_function(static fn() => \RealmForge\Tests\DbTestCase::dropDatabase($name));
    putenv('REALMFORGE_LOCAL_CONFIG=' . sys_get_temp_dir() . '/realmforge_test_no_local_config.php');
    putenv('REALMFORGE_SETUP_KEEP=1');
    $config = \RealmForge\Core\Config::load();
    $config['database'] = $server + ['database' => $name, 'configured' => true];
    $config['game']['ruleset'] = $ruleset;
    $config = $extra + $config;
    $db = new \RealmForge\Core\Database($config);
    check('test database built', (new \RealmForge\Services\Migrator($db, schemaKey($engine)))->migrate()['success'], true);
    return [$config, $db];
}
