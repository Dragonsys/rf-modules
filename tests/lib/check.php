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
 * passes. Lines of the ruleset's own events aren't checked here.
 *
 * @return list<string> "key: {name}" for each placeholder the engine doesn't pass
 */
function unfilledPlaceholders(string $engine, string $rulesetLang): array
{
    $theirs = require "$engine/lang/engine/en.php";
    $ours = require $rulesetLang;
    $names = static fn(string $line): array => preg_match_all('/\{([a-z_]+)\}/', $line, $m) ? $m[1] : [];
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
