<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * A push-your-luck dice duel against the house. Before the player rolls anything, the house takes its turn out of sight: it
 * rolls a die at a time, adding each roll to its total, until it has 10 or more, or until it rolls a 1, which busts it. The
 * player then rolls a die at a time the same way, and must roll at least once. A 1 busts the player and loses; any other roll
 * adds to the total, and the player may hold after any roll. Holding turns the house's total over: if the house busted, or the
 * player's total is higher, the player wins 1 to 1; equal totals tie and give the bet back; a lower total loses.
 *
 * The player knows only how the house plays, never what it rolled, so every roll is a bet that the house stopped lower. With
 * the best play, which holds from a total of 13, the house is ahead by 2%; tests/empire/casino.php works it out exactly.
 */
final class Duel extends Game
{
    /** The house keeps rolling until it has this total or more. */
    public const HOUSE_STOPS = 10;

    public static function title(): string
    {
        return 'Dice duel';
    }

    public static function about(): string
    {
        return 'The house rolls a die at a time out of sight until it has ' . self::HOUSE_STOPS . ' or more, or goes bust on a 1. Then you do '
            . 'the same: roll a die at a time to build your total, and hold whenever you dare. A 1 busts you and loses your bet. If you '
            . 'hold with more than the house, or the house busted, you win 1 to 1; the same total gives your bet back.';
    }

    public static function start(callable $pick, array $bet): array
    {
        $house = 0;
        while ($house < self::HOUSE_STOPS) {
            $die = Rules::die($pick);
            if ($die === 1) {
                $house = -1;
                break;
            }
            $house += $die;
        }
        $data = ['you' => [], 'house' => $house];
        return Rules::turn(false, 0, $data, 'The house has had its turn, and kept its total to itself. ' . self::table($data));
    }

    public static function actions(array $data): array
    {
        return $data['you'] === [] ? ['roll'] : ['roll', 'hold'];
    }

    public static function table(array $data): string
    {
        return $data['you'] === [] ? 'You have not rolled yet. Roll to start your total.'
            : 'You have rolled ' . Rules::join(array_map('strval', $data['you'])) . ', a total of ' . array_sum($data['you']) . '. Roll again or hold.';
    }

    public static function move(array $data, string $action, callable $pick): array
    {
        if (!in_array($action, self::actions($data), true)) {
            throw Rules::refuse(self::actions($data));
        }
        return $action === 'roll' ? self::roll($data, $pick) : self::hold($data);
    }

    /**
     * The player rolls: a 1 busts, anything else is added to the total.
     * @param array<string,mixed> $data @param callable(int):int $pick
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function roll(array $data, callable $pick): array
    {
        $die = Rules::die($pick);
        if ($die === 1) {
            return Rules::turn(true, Rules::LOSE, [], 'You roll a 1 and bust. The house had ' . self::houseTotal($data['house']) . '.');
        }
        $data['you'][] = $die;
        return Rules::turn(false, 0, $data, "You roll a $die. " . self::table($data));
    }

    /**
     * The player holds: the house turns over its total and it decides.
     * @param array<string,mixed> $data
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function hold(array $data): array
    {
        $mine = array_sum($data['you']);
        $theirs = (int)$data['house'];
        $back = match (true) {
            $theirs < 0 || $mine > $theirs => Rules::WIN,
            $mine === $theirs => Rules::PUSH,
            default => Rules::LOSE,
        };
        return Rules::turn(true, $back, [], "You hold with $mine. The house had " . self::houseTotal($theirs)
            . ($theirs < 0 ? ', so you win.' : ($mine === $theirs ? ': a tie.' : ($mine > $theirs ? ': yours is higher.' : ': yours is lower.'))));
    }

    /** The house's total in words: a number, or that it went bust. */
    private static function houseTotal(int $total): string
    {
        return $total < 0 ? 'gone bust' : (string)$total;
    }
}
