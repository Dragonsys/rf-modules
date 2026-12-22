<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

use RealmForge\Core\Random;

require_once __DIR__ . '/Game.php';
require_once __DIR__ . '/Blackjack.php';
require_once __DIR__ . '/DiceBlackjack.php';
require_once __DIR__ . '/Craps.php';
require_once __DIR__ . '/Roulette.php';
require_once __DIR__ . '/Slots.php';
require_once __DIR__ . '/Duel.php';

/**
 * What the casino's games have in common, with no database and no engine: the list of games, how a game's dice are drawn
 * from the game's random source, what a finished game returns, how a typed stake is read, and the shape of a turn. The
 * games themselves are one class each (Blackjack.php and the others, all a Game); the module's class (Casino.php) loads
 * this file and does everything that touches the game; tests/empire/casino.php checks the rules on their own.
 *
 * Every game returns its money as tenths of the stake, so that a win of 3 to 2 is whole: 20 is the stake and its win
 * (even money), 10 is the stake back, 0 is a loss. The house rounds down to a whole unit of the resource.
 */
final class Rules
{
    /** What a finished game returns for an even-money win: the stake and as much again. */
    public const WIN = 20;
    /** What it returns for a tie: the stake. */
    public const PUSH = 10;
    /** What it returns for a loss. */
    public const LOSE = 0;
    /** The largest stake a form may carry: well inside what a database column holds, so no payout here overflows. */
    public const LARGEST = 999_999_999_999;

    /** The games, by the key a move is made with (a lower-case word of up to 16 letters). */
    public const GAMES = [
        'blackjack' => Blackjack::class,
        'dicejack' => DiceBlackjack::class,
        'craps' => Craps::class,
        'roulette' => Roulette::class,
        'slots' => Slots::class,
        'duel' => Duel::class,
    ];

    /** The moves of the games that go on over several turns, as a button reads them. */
    public const ACTIONS = ['hit' => 'Hit', 'stand' => 'Stand', 'roll' => 'Roll', 'hold' => 'Hold'];

    /** The class of a game by its key, or null for a key no game has. */
    public static function game(string $key): ?string
    {
        return self::GAMES[$key] ?? null;
    }

    /**
     * What a finished game returns for a stake: a number of tenths of it, rounded down to a whole unit.
     */
    public static function back(int $stake, int $tenths): int
    {
        return intdiv($stake * $tenths, 10);
    }

    /**
     * A typed stake: a whole number of at least 1, spaces and thousands commas allowed.
     * @return ?int null for anything else, or for a number past LARGEST
     */
    public static function parseStake(mixed $given): ?int
    {
        if (is_int($given)) {
            $n = $given;
        } elseif (is_string($given) && preg_match('/^\s*[0-9][0-9,]*\s*$/', $given) === 1) {
            $n = (int)str_replace(',', '', trim($given));
        } else {
            return null;
        }
        return $n >= 1 && $n <= self::LARGEST ? $n : null;
    }

    /**
     * The game's dice as the games take them: a position from 0 up to one less than the count, taken from the game's
     * random source (`between()` may give the top of its range, which is clamped).
     * @return \Closure(int):int
     */
    public static function picker(Random $random): \Closure
    {
        return static fn(int $count): int => max(0, min($count - 1, (int)floor($random->between(0, $count))));
    }

    /**
     * One position of $count from the dice, checked.
     * @param callable(int):int $pick
     * @throws \RangeException when the dice give a position outside 0 to $count - 1
     */
    public static function pick(callable $pick, int $count): int
    {
        $at = $pick($count);
        if ($at < 0 || $at >= $count) {
            throw new \RangeException("The dice gave position $at out of $count");
        }
        return $at;
    }

    /**
     * One roll of a six-sided die, 1 to 6.
     * @param callable(int):int $pick
     */
    public static function die(callable $pick): int
    {
        return self::pick($pick, 6) + 1;
    }

    /**
     * What a game answers for a move: whether it is over, what it returns (tenths of the stake), the state to keep when
     * it is not over, and the words that tell what happened (the module adds what it means for the player's money).
     * @param array<string,mixed> $data
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    public static function turn(bool $over, int $back, array $data, string $said): array
    {
        return ['over' => $over, 'back' => $over ? $back : 0, 'data' => $over ? [] : $data, 'said' => $said];
    }

    /**
     * The refusal for a move that does not fit: one the game does not have, or not at this point.
     * @param list<string> $allowed
     */
    public static function refuse(array $allowed): \DomainException
    {
        return new \DomainException($allowed === []
            ? 'This game is played in one go: there is nothing to do but start it.'
            : "That move does not fit this game now. You can " . self::join(array_map(static fn(string $a): string => strtolower(self::ACTIONS[$a] ?? $a), $allowed), 'or') . '.');
    }

    /**
     * A list in plain words: "a", "a and b", "a, b and c".
     * @param list<string> $items
     */
    public static function join(array $items, string $last = 'and'): string
    {
        $end = array_pop($items);
        return $items === [] ? (string)$end : implode(', ', $items) . " $last $end";
    }
}
