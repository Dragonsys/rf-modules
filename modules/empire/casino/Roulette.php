<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * American roulette, with a wheel of 38 pockets: 1 to 36, a 0 and a 00 (the pocket 37 here). One bet on one spin, of eight
 * kinds that pay from 1 to 1 up to 35 to 1: a single number, a split (two numbers side by side or one above the other on
 * the cloth), a street (a row of three), a corner (four numbers around one point), a dozen, a column, red or black, odd or
 * even. Every bet pays so that its chance and its payout fall the same 2 in 38 short of fair, so the house is ahead by 5.26%
 * whatever the bet. The 0 and the 00 are neither red nor black, odd nor even, and in no dozen or column, so they always
 * beat the outside bets; only a single number can pick them.
 *
 * The cloth is three columns wide: row r holds the numbers 3r - 2, 3r - 1 and 3r, and column c the numbers that leave c
 * when divided by 3 (with 3 for the multiples of 3).
 */
final class Roulette extends Game
{
    /** How many pockets the wheel has, and which one is the 00. */
    public const POCKETS = 38;
    public const DOUBLE_ZERO = 37;

    /** The kinds of bet, with what each pays as a multiple of the stake won (a street pays 11 to 1 and returns the stake too). */
    private const BETS = [
        'straight' => ['label' => 'Single number', 'pays' => 35],
        'split' => ['label' => 'Split', 'pays' => 17],
        'street' => ['label' => 'Street', 'pays' => 11],
        'corner' => ['label' => 'Corner', 'pays' => 8],
        'dozen' => ['label' => 'Dozen', 'pays' => 2],
        'column' => ['label' => 'Column', 'pays' => 2],
        'colour' => ['label' => 'Red or black', 'pays' => 1],
        'parity' => ['label' => 'Odd or even', 'pays' => 1],
    ];

    /** The red numbers; the other numbers from 1 to 36 are black. */
    private const RED = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

    public static function title(): string
    {
        return 'Roulette';
    }

    public static function about(): string
    {
        return 'Place one bet and spin the wheel, which has the numbers 1 to 36 and a 0 and a 00. A single number pays 35 to 1, a split '
            . '(two numbers side by side) 17 to 1, a street (a row of three) 11 to 1, a corner (four numbers around a point) 8 to 1, '
            . 'a dozen or a column 2 to 1, and red or black and odd or even 1 to 1. The 0 and the 00 beat every bet but a single number.';
    }

    public static function bets(): array
    {
        $list = [];
        foreach (self::BETS as $type => $bet) {
            $list[] = ['type' => $type, 'label' => $bet['label'], 'pays' => $bet['pays'], 'options' => self::options($type)];
        }
        return $list;
    }

    public static function bet(array $given): array
    {
        $type = is_string($given['type'] ?? null) ? $given['type'] : '';
        if (!isset(self::BETS[$type])) {
            throw new \InvalidArgumentException('Choose the kind of bet you want to make.');
        }
        $pick = is_scalar($given['pick'] ?? null) ? (string)$given['pick'] : '';
        if (!isset(self::options($type)[$pick])) {
            throw new \InvalidArgumentException('That choice is not on the table for this kind of bet.');
        }
        return ['type' => $type, 'pick' => $pick];
    }

    public static function start(callable $pick, array $bet): array
    {
        $pocket = Rules::pick($pick, self::POCKETS);
        $won = in_array($pocket, self::covers($bet['type'], $bet['pick']), true);
        $pays = self::BETS[$bet['type']]['pays'];
        $said = 'The ball lands on ' . self::pocket($pocket) . '. Your bet: ' . self::BETS[$bet['type']]['label'] . ', '
            . self::options($bet['type'])[$bet['pick']] . '. ' . ($won ? "That bet pays $pays to 1." : 'That bet loses.');
        return Rules::turn(true, $won ? ($pays + 1) * 10 : Rules::LOSE, [], $said);
    }

    /**
     * The pockets a bet wins on, from its kind and its choice (as bet() checked them).
     * @return list<int>
     */
    public static function covers(string $type, string $pick): array
    {
        $n = (int)$pick;
        return match ($type) {
            'straight' => [$pick === '00' ? self::DOUBLE_ZERO : $n],
            'split' => array_map('intval', explode('-', $pick)),
            'street' => [$n, $n + 1, $n + 2],
            'corner' => [$n, $n + 1, $n + 3, $n + 4],
            'dozen' => range(12 * ($n - 1) + 1, 12 * $n),
            'column' => range($n, $n + 33, 3),
            'colour' => $pick === 'red' ? self::RED : array_values(array_diff(range(1, 36), self::RED)),
            default => array_values(array_filter(range(1, 36), static fn(int $x): bool => $x % 2 === ($pick === 'odd' ? 1 : 0))),
        };
    }

    /**
     * What a kind of bet may be placed on: choice => words.
     * @return array<string,string>
     */
    private static function options(string $type): array
    {
        $out = [];
        switch ($type) {
            case 'straight':
                foreach (['0', '00', ...range(1, 36)] as $value) {
                    $out[(string)$value] = (string)$value;
                }
                break;
            case 'split':
                for ($a = 1; $a <= 36; $a++) {
                    if ($a % 3 !== 0) {
                        $out["$a-" . ($a + 1)] = "$a and " . ($a + 1);
                    }
                    if ($a <= 33) {
                        $out["$a-" . ($a + 3)] = "$a and " . ($a + 3);
                    }
                }
                break;
            case 'street':
                for ($a = 1; $a <= 34; $a += 3) {
                    $out[(string)$a] = Rules::join([(string)$a, (string)($a + 1), (string)($a + 2)]);
                }
                break;
            case 'corner':
                for ($a = 1; $a <= 32; $a++) {
                    if ($a % 3 !== 0) {
                        $out[(string)$a] = Rules::join(array_map('strval', [$a, $a + 1, $a + 3, $a + 4]));
                    }
                }
                break;
            case 'dozen':
                $out = ['1' => 'First dozen, 1 to 12', '2' => 'Second dozen, 13 to 24', '3' => 'Third dozen, 25 to 36'];
                break;
            case 'column':
                $out = ['1' => 'First column, 1, 4, 7 and on to 34', '2' => 'Second column, 2, 5, 8 and on to 35',
                    '3' => 'Third column, 3, 6, 9 and on to 36'];
                break;
            case 'colour':
                $out = ['red' => 'Red', 'black' => 'Black'];
                break;
            default:
                $out = ['odd' => 'Odd', 'even' => 'Even'];
        }
        return $out;
    }

    /** A pocket in words: "red 17", "black 4", "green 0". */
    private static function pocket(int $pocket): string
    {
        return match (true) {
            $pocket === 0 => 'green 0',
            $pocket === self::DOUBLE_ZERO => 'green 00',
            default => (in_array($pocket, self::RED, true) ? 'red ' : 'black ') . $pocket,
        };
    }
}
