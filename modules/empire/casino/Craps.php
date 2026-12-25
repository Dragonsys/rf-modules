<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * Craps with one bet, the pass line, played out in a single move. The come-out roll of two dice decides at once on a 7 or an
 * 11 (a win) or on a 2, 3 or 12 (a loss). Any other total becomes the point, and the dice are rolled again until the point
 * comes up (a win) or a 7 does (a loss). A win pays 1 to 1. The house is ahead by 7 in 495, about 1.4%.
 */
final class Craps extends Game
{
    /** The most rolls one game may take: a safety stop for dice that never settle, which a fair pair does not come near. */
    private const MOST_ROLLS = 1000;

    public static function title(): string
    {
        return 'Craps';
    }

    public static function about(): string
    {
        return 'Bet on the pass line. The first roll of two dice wins on 7 or 11 and loses on 2, 3 or 12. Any other total becomes '
            . 'your point, and the dice keep rolling: you win if the point comes up again before a 7, and lose if the 7 comes first. '
            . 'A win pays 1 to 1. The whole game is played out when you press the button.';
    }

    public static function start(callable $pick, array $bet): array
    {
        $first = self::roll($pick);
        $rolls = [$first];
        $won = self::comeOut($first[0]);
        $point = $first[0];
        for ($n = 0; $won === null && $n < self::MOST_ROLLS; $n++) {
            $rolls[] = $next = self::roll($pick);
            $won = self::point($point, $next[0]);
        }
        if ($won === null) {
            throw new \RangeException('The dice never settled the point');
        }
        $said = 'Come-out roll: ' . self::pair($first) . '. ';
        if (count($rolls) > 1) {
            $said .= "The point is $point. Then you roll " . Rules::join(array_map(static fn(array $r): string => (string)$r[0], array_slice($rolls, 1)))
                . ($won ? ': you make your point.' : ': the 7 came before your point, so you lose.');
        } else {
            $said .= $won ? 'A natural: you win.' : 'Craps: you lose.';
        }
        return Rules::turn(true, $won ? Rules::WIN : Rules::LOSE, [], $said);
    }

    /**
     * How the come-out roll goes: true for a win (7 or 11), false for a loss (2, 3 or 12), null for a point.
     */
    public static function comeOut(int $total): ?bool
    {
        return match (true) {
            $total === 7 || $total === 11 => true,
            $total === 2 || $total === 3 || $total === 12 => false,
            default => null,
        };
    }

    /**
     * How a roll after the come-out goes: true when it is the point, false for a 7, null to roll again.
     */
    public static function point(int $point, int $total): ?bool
    {
        return $total === $point ? true : ($total === 7 ? false : null);
    }

    /**
     * Two dice: their total and each die.
     * @param callable(int):int $pick
     * @return array{0:int, 1:int, 2:int}
     */
    private static function roll(callable $pick): array
    {
        $a = Rules::die($pick);
        $b = Rules::die($pick);
        return [$a + $b, $a, $b];
    }

    /**
     * A roll in words: "3 + 4 = 7".
     * @param array{0:int, 1:int, 2:int} $roll
     */
    private static function pair(array $roll): string
    {
        return "$roll[1] + $roll[2] = $roll[0]";
    }
}
