<?php

declare(strict_types=1);

/**
 * What the computer-player checks of the empire rulesets share (RealmForge 0.6, docs/RULESETS.md#computer-players): a seeded
 * random source, the check of a `computer` section's name words, rival lists, a sweep of a strategy over every personality,
 * difficulty and seed, and the questions the checks ask of the moves that come out. A check file requires this after check.php.
 */

/**
 * The strategy's dice: a Lehmer generator (the "minimal standard", x * 48271 mod 2^31 - 1) over a seed, so a run is the same
 * every time and no test reaches for the language's own generators.
 */
final class SeededRandom implements \RealmForge\Core\Random
{
    private const MODULUS = 2147483647;

    private int $state = 1;

    public function seed(int $seed): void
    {
        $this->state = 1 + crc32("seed $seed") % (self::MODULUS - 1);   // close seeds start far apart
    }

    public function between(float $min, float $max): float
    {
        $this->state = $this->state * 48271 % self::MODULUS;
        return $min + ($this->state - 1) / (self::MODULUS - 2) * ($max - $min);
    }
}

/** Whether the engine can run computer players at all (0.6 and later): the strategy, the context and the ruleset's hook. */
function computerEngine(object $ruleset): bool
{
    return class_exists(\RealmForge\Engine\Computer\EmpireStrategy::class) && class_exists(\RealmForge\Core\ComputerContext::class)
        && method_exists($ruleset, 'computer');
}

/** The checks every `computer.names` section gets: both kinds of word, and each a valid name. */
function computerNameChecks(array $cfg): void
{
    $words = $cfg['computer']['names'] ?? [];
    check('computer names: player words are 2 to 12 letters or digits', array_values(array_filter($words['players'] ?? [],
        static fn (string $w): bool => preg_match('/^[A-Za-z0-9]{2,12}$/', $w) !== 1)), []);
    check('computer names: empire words pass the empire name rule', array_values(array_filter($words['empires'] ?? [],
        static fn (string $w): bool => preg_match('/^[A-Za-z0-9][A-Za-z0-9 \'.-]{1,30}[A-Za-z0-9.]$/', $w) !== 1 || str_contains($w, '  '))), []);
    check('computer names: there are words of both kinds', [count($words['players'] ?? []) >= 5, count($words['empires'] ?? []) >= 5], [true, true]);
}

/**
 * The rivals a context lists, as GET /api/v1/me shows them: a closure that gives one rival for each score, numbered from 2 (or
 * by $ids), named "<label><number>".
 * @param list<int> $scores
 * @param ?list<int> $ids
 */
function computerRivals(array $scores, string $label = 'Rival', int $land = 0, ?array $ids = null): \Closure
{
    return static fn (): array => array_map(static fn (int $id, int $score): array => ['empire_id' => $id, 'name' => "$label$id", 'rank' => $id,
        'score' => $score, 'land' => $land, 'protected' => false, 'range' => false, 'friend' => false, 'distance' => null, 'reach' => true],
        $ids ?? range(2, 1 + count($scores)), $scores);
}

/**
 * Every move a strategy makes over the personalities, difficulties and seeds, at the steps given: a list of runs, each a list of
 * moves. Options: personalities, difficulties, seeds (how many, 15), steps ([0]), budget (the view's turns), refused (moves the
 * game refused), wire (the actions the context says the game has), and acts: only the moves of the game's own actions
 * ('act'), as [the action's name, its params] instead of [the move's action, its params].
 * @param array<string,mixed> $view
 * @return list<list<array{0:string,1:array<string,mixed>}>>
 */
function computerSweep(\RealmForge\Core\ComputerStrategy $strategy, array $view, \Closure $rivals, array $opts = []): array
{
    $dice = new SeededRandom();
    $wire = $opts['wire'] ?? ['turns' => ['action', 'times'], 'act' => ['action', 'target', 'item', 'amount']];
    $runs = [];
    foreach ($opts['personalities'] ?? ['builder', 'raider', 'trader', 'turtle'] as $personality) {
        foreach ($opts['difficulties'] ?? ['easy', 'normal', 'hard'] as $difficulty) {
            for ($seed = 1; $seed <= ($opts['seeds'] ?? 15); $seed++) {
                foreach ($opts['steps'] ?? [0] as $step) {
                    $dice->seed($seed);
                    $context = new \RealmForge\Core\ComputerContext(1, $personality, $difficulty, $view, $wire, 1_800_000_000,
                        $opts['budget'] ?? (int)$view['empire']['turns'], $step, $opts['refused'] ?? [], $dice, $rivals);
                    $moves = $strategy->decide($context);
                    if ($opts['acts'] ?? false) {
                        $runs[] = array_map(static fn (\RealmForge\Core\ComputerMove $m): array => [(string)$m->params['action'], $m->params],
                            array_values(array_filter($moves, static fn (\RealmForge\Core\ComputerMove $m): bool => $m->action === 'act')));
                    } else {
                        $runs[] = array_map(static fn (\RealmForge\Core\ComputerMove $m): array => [$m->action, $m->params], $moves);
                    }
                }
            }
        }
    }
    return $runs;
}

/**
 * The moves of one action in a list of runs.
 * @return list<array{0:string,1:array<string,mixed>}>
 */
function computerMoves(array $runs, string $action): array
{
    return array_merge([], ...array_map(static fn (array $run): array => array_values(array_filter($run,
        static fn (array $m): bool => $m[0] === $action)), $runs));
}

/** How many times the runs play an action. */
function computerCount(array $runs, string $action): int
{
    return count(computerMoves($runs, $action));
}

/**
 * How often the strategy plays each of the game's own actions over every personality and difficulty, 30 seeds each:
 * action => [times played, times with a target].
 * @param array<string,mixed> $view
 * @return array<string,array{0:int,1:int}>
 */
function computerPlayed(\RealmForge\Core\ComputerStrategy $strategy, array $view, \Closure $rivals): array
{
    $out = [];
    foreach (computerSweep($strategy, $view, $rivals, ['seeds' => 30, 'acts' => true]) as $run) {
        foreach ($run as [$action, $params]) {
            $out[$action] = [($out[$action][0] ?? 0) + 1, ($out[$action][1] ?? 0) + (isset($params['target']) ? 1 : 0)];
        }
    }
    return $out;
}

/**
 * The turns action the engine's own strategy spends most of its turns on ('' is a plain turn), for an empire with the given
 * turns and resources, over every personality and difficulty, 30 seeds each.
 * @param array<string,int> $resources
 */
function computerFavourite(\RealmForge\Rulesets\RulesetInterface $rules, int $turns, array $resources): ?string
{
    $view = ['empire' => ['status' => \RealmForge\Engine\Empire::ACTIVE, 'turns' => $turns, 'resources' => $resources, 'meters' => [],
        'protected_turns' => 0, 'score' => 100, 'population' => 100, 'units' => []]];
    $spent = [];
    foreach (computerSweep(new \RealmForge\Engine\Computer\EmpireStrategy($rules), $view, computerRivals([100, 100, 100]), ['seeds' => 30]) as $run) {
        foreach (computerMoves([$run], 'turns') as [, $params]) {
            $spent[(string)$params['action']] = ($spent[(string)$params['action']] ?? 0) + 1;
        }
    }
    arsort($spent);
    return array_key_first($spent);
}

/**
 * How many times the runs play an action, and whether each came right after the move that must precede it: $before gives that
 * move (as [action, params]) from the one it must precede.
 * @return array{0:bool,1:bool} [it was played at all, every one came after its move]
 */
function computerPreceded(array $runs, string $action, callable $before): array
{
    $played = 0;
    $preceded = true;
    foreach ($runs as $run) {
        foreach ($run as $i => $m) {
            if ($m[0] === $action) {
                $played++;
                $preceded = $preceded && $i > 0 && $run[$i - 1] === $before($m);
            }
        }
    }
    return [$played > 0, $preceded];
}

/** The war an attack must come after: declared on the same empire. */
function computerWar(array $attack): array
{
    return ['declare_war', ['target' => $attack[1]['target']]];
}
