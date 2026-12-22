<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * Slots with three reels. Each reel is the same strip of 20 stops (six cherries, five lemons, four plums, two bells, two
 * stars and a crown) and stops on any of them with the same chance. Three of a kind pays by its symbol, as many times the
 * stake as the table says (the stake is not returned on top); exactly two cherries pay 2 times; nothing else pays. Over the
 * 8,000 ways the reels can stop, the table gives back 94.3% of what is staked, so the house is ahead by about 5.7%.
 */
final class Slots extends Game
{
    /** The stops of one reel, in order. */
    public const STRIP = ['cherry', 'lemon', 'plum', 'cherry', 'bell', 'lemon', 'cherry', 'star', 'plum', 'lemon', 'cherry', 'crown',
        'lemon', 'plum', 'cherry', 'bell', 'lemon', 'cherry', 'star', 'plum'];

    /** What three of a kind pays, as a multiple of the stake. */
    public const TRIPLES = ['cherry' => 7, 'lemon' => 10, 'plum' => 15, 'bell' => 25, 'star' => 50, 'crown' => 200];

    /** What exactly two cherries pay, as a multiple of the stake. */
    public const TWO_CHERRIES = 2;

    /** How many reels there are. */
    public const REELS = 3;

    private const PLURALS = ['cherry' => 'cherries', 'lemon' => 'lemons', 'plum' => 'plums', 'bell' => 'bells', 'star' => 'stars', 'crown' => 'crowns'];

    public static function title(): string
    {
        return 'Slots';
    }

    public static function about(): string
    {
        $pays = [];
        foreach (self::TRIPLES as $symbol => $times) {
            $pays[] = "$times for " . self::PLURALS[$symbol];
        }
        return 'Spin three reels. Three of a kind pays this many times your bet: ' . Rules::join($pays) . '. Exactly two cherries pay '
            . self::TWO_CHERRIES . ' times. A win is paid as that many times your bet in all, so the bet itself is not returned on top.';
    }

    public static function start(callable $pick, array $bet): array
    {
        $symbols = [];
        for ($reel = 0; $reel < self::REELS; $reel++) {
            $symbols[] = self::STRIP[Rules::pick($pick, count(self::STRIP))];
        }
        $tenths = self::pays($symbols);
        return Rules::turn(true, $tenths, [], 'The reels stop on ' . Rules::join($symbols) . '. ' . self::describe($symbols, intdiv($tenths, 10)));
    }

    /**
     * What a stop of the reels pays, in tenths of the stake.
     * @param list<string> $symbols one for each reel
     */
    public static function pays(array $symbols): int
    {
        if (count(array_unique($symbols)) === 1) {
            return self::TRIPLES[$symbols[0]] * 10;
        }
        return count(array_filter($symbols, static fn(string $s): bool => $s === 'cherry')) === 2 ? self::TWO_CHERRIES * 10 : 0;
    }

    /**
     * What the stop is worth, in words.
     * @param list<string> $symbols
     */
    private static function describe(array $symbols, int $times): string
    {
        if ($times === 0) {
            return 'No win this time.';
        }
        $what = count(array_unique($symbols)) === 1 ? 'Three ' . self::PLURALS[$symbols[0]] : 'Two cherries';
        return "$what pay $times times your bet.";
    }
}
