<?php

declare(strict_types=1);

/**
 * What every package check shares: the engine path from the command line, the engine's autoloader, and check(),
 * which prints one line per check and counts the failures in $fail. A check file sets $usage and requires this.
 */
if (!isset($argv[1])) {
    fwrite(STDERR, "Usage: php $usage <path to realmforge> [<rulesets folder>]\n");
    exit(2);
}
$engine = $argv[1];
$dir = $argv[2] ?? dirname(__DIR__, 2) . '/rulesets';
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
