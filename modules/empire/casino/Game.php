<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

/**
 * What every game of the casino is, with no database and no engine: a name, a few lines of rules for the page, how a
 * game starts and, for the games played over several moves, what the player may do next and what each move does. A game
 * is only rules. It gets the dice as a function (`$pick`, see Rules::pick()) and gives back a *turn* (see Rules::turn()):
 * whether the game is over, what the house returns (in tenths of the stake), the state to keep for the next move and the
 * words that tell what happened. The module's class (Casino.php) does everything that touches the game.
 *
 * A game that is over in one move (craps, roulette, slots) overrides start() alone. A game played over several moves
 * (blackjack, dice blackjack, the dice duel) also overrides actions(), table() and move().
 */
abstract class Game
{
    /** The game's name for the page. */
    abstract public static function title(): string;

    /** The rules in a few plain sentences, for the page. */
    abstract public static function about(): string;

    /**
     * Begin a game: deal, spin or roll. A game that is over at once answers a finished turn.
     * @param callable(int):int $pick a position from 0 up to one less than the count it is given, evenly spread
     * @param array<string,mixed> $bet what bet() answered
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     */
    abstract public static function start(callable $pick, array $bet): array;

    /**
     * What the player may choose besides the stake, for the page: a list of kinds of bet, each with a `type`, a `label`,
     * what it `pays` (to 1) and its `options` (value => label). Most games have no bet to choose.
     * @return list<array{type:string, label:string, pays:int, options:array<string,string>}>
     */
    public static function bets(): array
    {
        return [];
    }

    /**
     * The player's choice from a form, checked: what start() gets as its bet.
     * @param array<string,mixed> $given
     * @return array<string,mixed>
     * @throws \InvalidArgumentException when the choice is not one the game offers
     */
    public static function bet(array $given): array
    {
        return [];
    }

    /**
     * What the player may do now in an open game, by the key Rules::ACTIONS names it with.
     * @param array<string,mixed> $data the state of the game
     * @return list<string>
     */
    public static function actions(array $data): array
    {
        return [];
    }

    /**
     * What is on the table, in words, for the player to read: what the player holds and what of the house's can be seen.
     * @param array<string,mixed> $data the state of the game
     */
    public static function table(array $data): string
    {
        return '';
    }

    /**
     * One more move of an open game.
     * @param array<string,mixed> $data the state of the game
     * @param callable(int):int $pick the dice, as in start()
     * @return array{over:bool, back:int, data:array<string,mixed>, said:string}
     * @throws \DomainException when the game has no such move, or not now
     */
    public static function move(array $data, string $action, callable $pick): array
    {
        throw Rules::refuse([]);
    }
}
