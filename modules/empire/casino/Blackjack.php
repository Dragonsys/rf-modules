<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * Blackjack against the house, hit or stand. Each hand is dealt from a full deck of 52 cards, so nothing carries over
 * from one hand to the next. The player and the house are each dealt two cards, the house's second face down. If either
 * has blackjack (an ace and a ten or a face card) the hand is settled at once: a blackjack pays 3 to 2, two blackjacks
 * tie, and the house's alone takes the bet. Otherwise the player hits (takes a card) or stands, and 21 stands by itself.
 * Over 21 is a bust and loses. The house then draws until it has 17 or more and stands on every 17, soft ones too. A
 * higher total wins 1 to 1, a bust by the house wins, and equal totals tie.
 *
 * With no doubling, splitting or insurance on offer, the best play (hit up to 11, stand from 17, and in between by what the
 * house shows) leaves the house about 2% ahead; tests/empire/casino.php measures it.
 *
 * A card is a number from 0 to 51: its rank is the number modulo 13 (0 is the ace, 9 the ten, 10 to 12 the jack, queen
 * and king) and its suit is the number divided by 13.
 */
final class Blackjack extends Game
{
    /** The house stands on this total or more. */
    public const STANDS_ON = 17;
    /** The top total before a hand busts. */
    public const BUST_OVER = 21;
    /** What a blackjack returns, in tenths of the stake: it pays 3 to 2. */
    public const BLACKJACK = 25;

    private const RANKS = ['Ace', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'Jack', 'Queen', 'King'];
    private const SUITS = ['spades', 'hearts', 'diamonds', 'clubs'];

    public static function title(): string
    {
        return 'Blackjack';
    }

    public static function about(): string
    {
        return 'Get closer to 21 than the house without going over. Aces count 1 or 11 and faces count 10. Hit to take another card, '
            . 'stand to stop; 21 stops by itself. The house draws until it has 17 and stands on every 17. A win pays 1 to 1, '
            . 'a blackjack (an ace and a ten or face card dealt together) pays 3 to 2, and a tie gives your bet back.';
    }

    public static function start(callable $pick, array $bet): array
    {
        $you = [self::draw([], $pick)];
        $house = [self::draw($you, $pick)];
        $you[] = self::draw([...$you, ...$house], $pick);
        $house[] = self::draw([...$you, ...$house], $pick);
        $mine = self::blackjack($you);
        $theirs = self::blackjack($house);
        if (!$mine && !$theirs) {
            return Rules::turn(false, 0, ['you' => $you, 'house' => $house], 'You are dealt in. ' . self::table(['you' => $you, 'house' => $house]));
        }
        $back = $mine ? ($theirs ? Rules::PUSH : self::BLACKJACK) : Rules::LOSE;
        $who = $mine ? ($theirs ? 'You and the house both have blackjack' : 'Blackjack for you') : 'The house has blackjack';
        return Rules::turn(true, $back, [], self::reveal($you, $house, "$who."));
    }

    public static function actions(array $data): array
    {
        return ['hit', 'stand'];
    }

    public static function table(array $data): string
    {
        return 'You hold ' . self::hand($data['you']) . '. The house shows the ' . self::name($data['house'][0]) . ' and has one card face down.';
    }

    public static function move(array $data, string $action, callable $pick): array
    {
        return match ($action) {
            'hit' => self::hit($data, $pick),
            'stand' => self::stand($data['you'], $data['house'], $pick, ''),
            default => throw Rules::refuse(self::actions($data)),
        };
    }

    /**
     * The player takes a card: a bust loses, 21 stands by itself, and anything else leaves the hand open.
     * @param array<string,mixed> $data
     * @param callable(int):int $pick
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function hit(array $data, callable $pick): array
    {
        $you = $data['you'];
        $house = $data['house'];
        $card = self::draw([...$you, ...$house], $pick);
        $you[] = $card;
        $drew = 'You draw the ' . self::name($card) . '. ';
        $total = self::total($you)[0];
        if ($total > self::BUST_OVER) {
            return Rules::turn(true, Rules::LOSE, [], self::reveal($you, $house, 'That is a bust.', $drew));
        }
        return $total === self::BUST_OVER
            ? self::stand($you, $house, $pick, $drew)
            : Rules::turn(false, 0, ['you' => $you, 'house' => $house], $drew . self::table(['you' => $you, 'house' => $house]));
    }

    /**
     * The player stands: the house turns its card over and draws to 17, and the totals decide.
     * @param list<int> $you @param list<int> $house @param callable(int):int $pick
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    private static function stand(array $you, array $house, callable $pick, string $before): array
    {
        while (self::total($house)[0] < self::STANDS_ON) {
            $house[] = self::draw([...$you, ...$house], $pick);
        }
        [$mine] = self::total($you);
        [$theirs] = self::total($house);
        $back = match (true) {
            $theirs > self::BUST_OVER || $mine > $theirs => Rules::WIN,
            $mine === $theirs => Rules::PUSH,
            default => Rules::LOSE,
        };
        $why = $theirs > self::BUST_OVER ? 'The house busts.' : ($mine === $theirs ? 'It is a tie.' : ($mine > $theirs ? 'Your total is higher.' : 'The house is higher.'));
        return Rules::turn(true, $back, [], self::reveal($you, $house, $why, $before));
    }

    /**
     * A card the hand has not been dealt: one of the cards left in the deck, by position.
     * @param list<int> $dealt @param callable(int):int $pick
     */
    private static function draw(array $dealt, callable $pick): int
    {
        $left = array_values(array_diff(range(0, 51), $dealt));
        return $left[Rules::pick($pick, count($left))];
    }

    /** The best total of a hand, counting each ace as 11 while that does not bust, and whether an ace is still counted as 11.
     * @param list<int> $cards
     * @return array{0:int, 1:bool}
     */
    public static function total(array $cards): array
    {
        $sum = 0;
        $aces = 0;
        foreach ($cards as $card) {
            $rank = $card % 13;
            $sum += min($rank + 1, 10);
            $aces += $rank === 0 ? 1 : 0;
        }
        return $aces > 0 && $sum + 10 <= self::BUST_OVER ? [$sum + 10, true] : [$sum, false];
    }

    /**
     * Blackjack: two cards that make 21.
     * @param list<int> $cards
     */
    public static function blackjack(array $cards): bool
    {
        return count($cards) === 2 && self::total($cards)[0] === self::BUST_OVER;
    }

    /** A card's name: "Ace of spades", "7 of hearts". */
    public static function name(int $card): string
    {
        return self::RANKS[$card % 13] . ' of ' . self::SUITS[intdiv($card, 13)];
    }

    /**
     * A hand in words with its total: "Ace of spades and 6 of hearts (soft 17)", or "(blackjack)".
     * @param list<int> $cards
     */
    private static function hand(array $cards): string
    {
        [$total, $soft] = self::total($cards);
        $worth = self::blackjack($cards) ? 'blackjack' : ($soft ? 'soft ' : '') . $total;
        return Rules::join(array_map(self::name(...), $cards)) . " ($worth)";
    }

    /**
     * Both hands with every card face up, and what decided the game, after what the player did just before.
     * @param list<int> $you @param list<int> $house
     */
    private static function reveal(array $you, array $house, string $why, string $before = ''): string
    {
        return $before . 'You hold ' . self::hand($you) . '. The house holds ' . self::hand($house) . ". $why";
    }
}
