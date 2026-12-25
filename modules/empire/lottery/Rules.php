<?php

declare(strict_types=1);

namespace RealmForge\Modules\Lottery;

/**
 * The lottery's rules, with no database and no engine: what a pick must look like, how a quick pick and a draw choose
 * their numbers, how many numbers match, what a ticket wins, how the jackpot is split and how it grows. The module's
 * class (Lottery.php) loads this file and does everything that touches the game; tests/empire/lottery.php checks
 * these rules on their own.
 */
final class Rules
{
    /** A ticket holds this many different numbers... */
    public const PICKS = 5;
    /** ...from 1 up to this one. */
    public const HIGHEST = 20;
    /** What a ticket with this many matches wins, as a multiple of its price. Five matches win the jackpot instead. */
    public const PRIZES = [3 => 2, 4 => 20];

    /**
     * A pick from a form: whole numbers, five different ones from 1 to 20.
     * @param array<array-key,mixed> $given
     * @return array{0:?list<int>, 1:?string} the numbers in order, or null and why not: `count`, `range` or `repeat`
     */
    public static function parse(array $given): array
    {
        if (count($given) !== self::PICKS) {
            return [null, 'count'];
        }
        $numbers = [];
        foreach ($given as $value) {
            $n = is_int($value) ? $value : filter_var($value, FILTER_VALIDATE_INT);
            if (!is_int($n) || $n < 1 || $n > self::HIGHEST) {
                return [null, 'range'];
            }
            $numbers[] = $n;
        }
        if (count(array_unique($numbers)) !== self::PICKS) {
            return [null, 'repeat'];
        }
        sort($numbers);
        return [$numbers, null];
    }

    /** What a refused pick should say, in plain words. */
    public static function reason(string $why): string
    {
        return match ($why) {
            'count' => 'Pick exactly ' . self::PICKS . ' numbers.',
            'repeat' => 'Pick ' . self::PICKS . ' different numbers: a number can be on a ticket only once.',
            default => 'Pick numbers from 1 to ' . self::HIGHEST . '.',
        };
    }

    /**
     * Five different numbers chosen at random, in order: a quick pick, or a draw. Each is taken from the numbers not yet
     * chosen, by the position `$pick` gives.
     * @param callable(int):int $pick a position from 0 up to one less than the count it is given, evenly spread
     * @return list<int>
     */
    public static function random(callable $pick): array
    {
        $left = range(1, self::HIGHEST);
        $chosen = [];
        for ($i = 0; $i < self::PICKS; $i++) {
            $at = $pick(count($left));
            if ($at < 0 || $at >= count($left)) {
                throw new \RangeException("The dice gave position $at out of " . count($left));
            }
            $chosen[] = array_splice($left, $at, 1)[0];
        }
        sort($chosen);
        return $chosen;
    }

    /**
     * How many of a ticket's numbers were drawn.
     * @param list<int> $ticket @param list<int> $drawn
     */
    public static function matches(array $ticket, array $drawn): int
    {
        return count(array_intersect($ticket, $drawn));
    }

    /** What a ticket wins besides the jackpot: 0 for fewer than three matches and for five (the jackpot's). */
    public static function prize(int $matches, int $price): int
    {
        return (self::PRIZES[$matches] ?? 0) * $price;
    }

    /**
     * The jackpot shared out evenly among the tickets that matched all five; what does not divide stays in the jackpot.
     * @return array{0:int, 1:int} what each winning ticket gets, and what is left over
     */
    public static function split(int $jackpot, int $winners): array
    {
        return $winners < 1 ? [0, $jackpot] : [intdiv($jackpot, $winners), $jackpot % $winners];
    }

    /** What a ticket adds to the jackpot: a whole percent of its price, rounded down. */
    public static function growth(int $price, int $share): int
    {
        return intdiv($price * $share, 100);
    }

    /**
     * How many of all the possible tickets match a draw in 0 to 5 numbers: choose the matching ones from the five drawn
     * and the rest from the fifteen that were not.
     * @return array<int,int> matches => tickets
     */
    public static function odds(): array
    {
        $odds = [];
        for ($m = 0; $m <= self::PICKS; $m++) {
            $odds[$m] = self::choose(self::PICKS, $m) * self::choose(self::HIGHEST - self::PICKS, self::PICKS - $m);
        }
        return $odds;
    }

    /** How many different tickets there are. */
    public static function tickets(): int
    {
        return self::choose(self::HIGHEST, self::PICKS);
    }

    /**
     * What all the possible tickets would win together, for a ticket price and a jackpot: the fixed prizes on the odds,
     * and the jackpot once. Divide by tickets() for what a ticket is worth on average. That stays below the price
     * until the jackpot passes 11,904 times the price.
     */
    public static function payout(int $price, int $jackpot): int
    {
        $odds = self::odds();
        $total = $jackpot * $odds[self::PICKS];
        foreach (self::PRIZES as $matches => $times) {
            $total += $odds[$matches] * $times * $price;
        }
        return $total;
    }

    private static function choose(int $n, int $k): int
    {
        $ways = 1;
        for ($i = 1; $i <= $k; $i++) {
            $ways = intdiv($ways * ($n - $k + $i), $i);
        }
        return $ways;
    }
}
