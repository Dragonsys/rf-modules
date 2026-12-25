<?php

declare(strict_types=1);

namespace RealmForge\Modules\Moneylender;

/**
 * The moneylender's rules, with no database and no engine: what an empire is worth to the lender, how much it may owe,
 * what interest and the vault's fee come to, how a collection takes what it can, and how a typed amount is read. The
 * module's class (Moneylender.php) loads this file and does everything that touches the game; tests/empire/moneylender.php
 * checks these rules on their own.
 *
 * Rates are in hundredths of a percent (basis points): 100 is 1%. Every charge is rounded up to a whole unit, so a
 * small sum still pays something and a rate above 0 never rounds down to nothing.
 */
final class Rules
{
    /** One whole, in hundredths of a percent. */
    public const BASIS = 10000;
    /** A day, in seconds. */
    public const DAY = 86400;
    /** The largest amount a form may carry: well inside what a database column holds, so no sum here overflows. */
    public const LARGEST = 999_999_999_999;

    /**
     * What the lender counts the empire as worth: its net worth where the ruleset works one out (the `networth`
     * section; it is 0 otherwise), and its score where it does not.
     */
    public static function worth(int $networth, int $score): int
    {
        return max(0, $networth > 0 ? $networth : $score);
    }

    /**
     * The most one empire may owe: a share of its worth (rounded down), and never more than the ruleset's `max_stake`
     * for the module when it sets one.
     */
    public static function creditLimit(int $worth, int $percent, ?int $cap): int
    {
        $worth = max(0, $worth);
        // worth / 100 first, so a big worth does not overflow when it is multiplied by the percent
        $limit = intdiv($worth, 100) * $percent + intdiv(($worth % 100) * $percent, 100);
        return $cap === null ? $limit : min($limit, max(0, $cap));
    }

    /** What an amount comes to at a rate in hundredths of a percent, rounded up: interest on a loan, or the vault's fee. */
    public static function charge(int $amount, int $basis): int
    {
        if ($amount < 1 || $basis < 1) {
            return 0;
        }
        return intdiv($amount, self::BASIS) * $basis + intdiv(($amount % self::BASIS) * $basis + self::BASIS - 1, self::BASIS);
    }

    /**
     * A vault deposit: the fee taken off it and what is left to go in the vault.
     * @return array{0:int, 1:int} the fee and the net amount
     */
    public static function deposit(int $amount, int $feeBasis): array
    {
        $fee = self::charge($amount, $feeBasis);
        return [$fee, $amount - $fee];
    }

    /**
     * The most that may be deposited so the net amount still fits in the vault's room, and the player has it.
     * Searches for it, because the fee is rounded up, so the net amount grows by 0 or 1 with each unit put in.
     */
    public static function maxDeposit(int $room, int $feeBasis, int $have): int
    {
        $low = 0;
        $high = max(0, $have);
        while ($low < $high) {
            $mid = intdiv($low + $high + 1, 2);
            if (self::deposit($mid, $feeBasis)[1] <= $room) {
                $low = $mid;
            } else {
                $high = $mid - 1;
            }
        }
        // a deposit that would put in nothing (the fee takes all of it) is no deposit
        return self::deposit($low, $feeBasis)[1] < 1 ? 0 : $low;
    }

    /**
     * A collection: the lender takes what is owed from what the empire holds first, then from its vault, each only down
     * to nothing.
     * @return array{0:int, 1:int, 2:int} taken from the empire, taken from the vault, and what is still owed
     */
    public static function collect(int $owed, int $held, int $vault): array
    {
        $owed = max(0, $owed);
        $fromEmpire = min($owed, max(0, $held));
        $fromVault = min($owed - $fromEmpire, max(0, $vault));
        return [$fromEmpire, $fromVault, $owed - $fromEmpire - $fromVault];
    }

    /**
     * A typed amount: a whole number of at least 1, which may be written with spaces or commas between its digits
     * (`12,500`). Null for anything else.
     */
    public static function parseAmount(mixed $given): ?int
    {
        if (is_int($given)) {
            $text = (string)$given;
        } elseif (is_string($given)) {
            $text = str_replace([',', ' ', "\u{a0}"], '', trim($given));
        } else {
            return null;
        }
        if ($text === '' || !ctype_digit($text) || strlen($text) > 12) {
            return null;
        }
        $n = (int)$text;
        return $n >= 1 && $n <= self::LARGEST ? $n : null;
    }
}
