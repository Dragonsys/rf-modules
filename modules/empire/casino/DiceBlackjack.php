<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * Blackjack played with dice, roll or hold. The player rolls two dice and may roll one more at a time to bring the total
 * closer to 21; going over 21 is a bust and loses, and reaching exactly 21 holds by itself. When the player holds, the house
 * rolls two dice and goes on rolling one at a time until it has 18 or more. If the house goes over 21 the player wins; if not,
 * the higher total wins, and equal totals tie. A win pays 9 to 10 (the house keeps a tenth of the winnings, which is what
 * gives it its edge, since the dice never run out the way a deck does), a tie gives the bet back.
 *
 * There are no hidden dice to play around: the house rolls only after the player holds, so the choice is one of odds
 * alone. With the best play, which holds from 19, the house is ahead by about 1.5%; tests/empire/casino.php works it out exactly.
 */
final class DiceBlackjack extends Game
{
    /** The top total before a hand busts, and the total that holds by itself. */
    public const TARGET = 21;
    /** The house goes on rolling until it has this total or more. */
    public const HOUSE_STANDS = 18;
    /** What a win returns, in tenths of the stake: it pays 9 to 10. */
    public const WIN = 19;

    public static function title(): string
    {
        return 'Dice blackjack';
    }

    public static function about(): string
    {
        return 'Blackjack with dice. You start with two dice. Roll one more at a time to get closer to ' . self::TARGET
            . ' without going over, and hold when you like; ' . self::TARGET . ' holds by itself. Then the house rolls two dice and keeps '
            . 'rolling until it has ' . self::HOUSE_STANDS . ' or more. A higher total wins, a bust loses, and a tie gives your bet back. '
            . 'A win pays 9 to 10.';
    }

    public static function start(callable $pick, array $bet): array
    {
        $you = [Rules::die($pick), Rules::die($pick)];
        return Rules::turn(false, 0, ['you' => $you], 'You roll the dice. ' . self::table(['you' => $you]));
    }

    public static function actions(array $data): array
    {
        return ['roll', 'hold'];
    }

    public static function table(array $data): string
    {
        return 'Your dice show ' . self::dice($data['you']) . '. Roll another or hold.';
    }

    public static function move(array $data, string $action, callable $pick): array
    {
        return match ($action) {
            'roll' => self::roll($data['you'], $pick),
            'hold' => self::hold($data['you'], $pick, ''),
            default => throw Rules::refuse(self::actions($data)),
        };
    }

    /**
     * The player rolls another die: over the target loses, the target holds, anything else leaves the game open.
     * @param list<int> $you @param callable(int):int $pick
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function roll(array $you, callable $pick): array
    {
        $you[] = $die = Rules::die($pick);
        $rolled = "You roll a $die. ";
        $total = array_sum($you);
        if ($total > self::TARGET) {
            return Rules::turn(true, Rules::LOSE, [], $rolled . 'Your dice show ' . self::dice($you) . '. That is a bust.');
        }
        return $total === self::TARGET
            ? self::hold($you, $pick, $rolled)
            : Rules::turn(false, 0, ['you' => $you], $rolled . self::table(['you' => $you]));
    }

    /**
     * The player holds: the house rolls its two dice and goes on to its total, and the totals decide.
     * @param list<int> $you @param callable(int):int $pick
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function hold(array $you, callable $pick, string $before): array
    {
        $house = [Rules::die($pick), Rules::die($pick)];
        while (array_sum($house) < self::HOUSE_STANDS) {
            $house[] = Rules::die($pick);
        }
        $mine = array_sum($you);
        $theirs = array_sum($house);
        $back = match (true) {
            $theirs > self::TARGET || $mine > $theirs => self::WIN,
            $mine === $theirs => Rules::PUSH,
            default => Rules::LOSE,
        };
        $why = $theirs > self::TARGET ? 'The house busts.' : ($mine === $theirs ? 'It is a tie.' : ($mine > $theirs ? 'Your total is higher.' : 'The house is higher.'));
        return Rules::turn(true, $back, [], $before . 'You hold with ' . self::dice($you) . '. The house rolls ' . self::dice($house) . ". $why");
    }

    /**
     * Dice in words with their total: "4, 6 and 3 (13)".
     * @param list<int> $dice
     */
    private static function dice(array $dice): string
    {
        return Rules::join(array_map('strval', $dice)) . ' (' . array_sum($dice) . ')';
    }
}
