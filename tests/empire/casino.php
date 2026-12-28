<?php

declare(strict_types=1);

/**
 * Checks for the casino module (modules/empire/casino) against a RealmForge checkout: the rules of each of its six games
 * worked out by hand with known dice (blackjack, dice blackjack, craps, roulette, slots and the dice duel: wins, losses,
 * ties, the moves that carry a game on and the moves that are refused), the house's edge in every game (worked out exactly,
 * or measured with a seeded generator, and in each case above 0), the Corner Kings entry (5 minutes a game, a top bet of
 * 2.5% of a vendor's cash, a vendor with too little cash locked out), and then the module in a game of Corner Kings on a
 * throw-away database: starting games through the host with its cap and its turn cost, a game kept between moves, what the
 * player may not see, settling, the refusals that take nothing, the admin's switches and the page. The database part needs
 * RealmForge 0.5 (module API 2) and a MySQL or MariaDB server whose account may create databases named rf_test_*: set
 * RF_TEST_DB_HOST, RF_TEST_DB_PORT, RF_TEST_DB_USER and RF_TEST_DB_PASS. Without them it is skipped (and fails when
 * RF_TEST_DB_REQUIRED is set, as in CI).
 *
 *   php tests/empire/casino.php <path to realmforge> [<rulesets folder>, default rulesets/empire]
 */
$usage = 'tests/empire/casino.php';
require dirname(__DIR__) . '/lib/check.php';
require dirname(__DIR__) . '/lib/computer.php';
$modules = dirname(__DIR__, 2) . '/modules/empire';
require "$modules/casino/Rules.php";

use RealmForge\Core\Random;
use RealmForge\Modules\Casino\Blackjack;
use RealmForge\Modules\Casino\Craps;
use RealmForge\Modules\Casino\DiceBlackjack;
use RealmForge\Modules\Casino\Duel;
use RealmForge\Modules\Casino\Game;
use RealmForge\Modules\Casino\Roulette;
use RealmForge\Modules\Casino\Rules;
use RealmForge\Modules\Casino\Slots;

/** Dice that give the numbers queued, in order, and refuse any that were not planned or are out of range. */
final class Rolls implements Random
{
    /** @var list<float> */
    private array $queue = [];

    public function queue(float ...$numbers): void
    {
        array_push($this->queue, ...$numbers);
    }

    public function left(): int
    {
        return count($this->queue);
    }

    public function between(float $min, float $max): float
    {
        if ($this->queue === []) {
            throw new LogicException("The dice ran out: a roll from $min to $max was asked for");
        }
        $v = array_shift($this->queue);
        if ($v < $min || $v > $max) {
            throw new LogicException("A roll of $v was given for a range of $min to $max");
        }
        return $v;
    }
}

/** A deck being dealt in a known order: the dice that make Rules::picker() draw these cards, one after another. */
final class Deck
{
    /** @var list<int> */
    private array $dealt = [];

    /**
     * The dice for the next cards, by short name: rank (A, 2 to 9, T, J, Q, K), then suit (S, H, D, C).
     * @return list<float>
     */
    public function draw(string ...$names): array
    {
        $dice = [];
        foreach ($names as $name) {
            $card = strpos('A23456789TJQK', $name[0]) + 13 * strpos('SHDC', $name[1]);
            $dice[] = $card - count(array_filter($this->dealt, static fn(int $c): bool => $c < $card)) + 0.5;
            $this->dealt[] = $card;
        }
        return $dice;
    }
}

/**
 * The dice for these faces of a six-sided die.
 * @return list<float>
 */
function faces(int ...$faces): array
{
    return array_map(static fn(int $f): float => $f - 0.5, $faces);
}

/**
 * The dice for these positions (a reel's stop, a wheel's pocket).
 * @return list<float>
 */
function spots(int ...$positions): array
{
    return array_map(static fn(int $p): float => $p + 0.5, $positions);
}

/**
 * Play a game of the rules alone with known dice: start it, make each move in turn, and answer every turn, the last one and
 * how many dice were left over.
 * @param class-string<Game> $class
 * @param list<float> $dice @param list<string> $moves @param array<string,mixed> $bet
 * @return array{turns:list<array<string,mixed>>, last:array<string,mixed>, left:int}
 */
function play(string $class, array $dice, array $moves = [], array $bet = []): array
{
    $rolls = new Rolls();
    $rolls->queue(...$dice);
    $pick = Rules::picker($rolls);
    $turns = [$class::start($pick, $bet)];
    foreach ($moves as $move) {
        $turns[] = $class::move(end($turns)['data'], $move, $pick);
    }
    return ['turns' => $turns, 'last' => end($turns), 'left' => $rolls->left()];
}

/**
 * What a played game came to, for a check: whether it is over, what it returns in tenths of the stake, and the dice left.
 * @param array{turns:list<array<string,mixed>>, last:array<string,mixed>, left:int} $played
 * @return array{0:bool, 1:int, 2:int}
 */
function came(array $played): array
{
    return [$played['last']['over'], $played['last']['back'], $played['left']];
}

/** What a move is refused with: the words of the module's refusal, the host's key, or "accepted". */
function refused(callable $move): string
{
    try {
        $move();
        return 'accepted';
    } catch (DomainException | InvalidArgumentException $e) {
        return $e->getMessage();
    } catch (\RealmForge\Core\GameError $e) {
        return $e->key;
    }
}

/**
 * The average result per unit staked over many games of a game with no bet to choose, played by $choose (which names the move
 * to make from the state of the game) with a seeded generator. Below 0 the house is ahead.
 * @param class-string<Game> $class @param callable(array<string,mixed>):string $choose
 */
function average(string $class, callable $choose, int $games, int $seed): float
{
    $random = new SeededRandom();
    $random->seed($seed);
    $pick = Rules::picker($random);
    $net = 0;
    for ($i = 0; $i < $games; $i++) {
        $turn = $class::start($pick, []);
        while (!$turn['over']) {
            $turn = $class::move($turn['data'], $choose($turn['data']), $pick);
        }
        $net += $turn['back'] - Rules::PUSH;
    }
    return $net / ($games * Rules::PUSH);
}

/**
 * Where a house that rolls dice until it reaches a total ends up, worked out exactly: the chance of each final total, and
 * under the key 0 of going bust. It busts by passing $over, or by rolling the face $bustFace (0 for none).
 * @param array<int,float> $start the chances of each total it starts from
 * @return array<int,float>
 */
function houseEnds(array $start, int $stops, int $over, int $bustFace): array
{
    $memo = [];
    $ends = static function (int $t) use (&$ends, &$memo, $stops, $over, $bustFace): array {
        if ($t > $over) {
            return [0 => 1.0];
        }
        if ($t >= $stops) {
            return [$t => 1.0];
        }
        if (!isset($memo[$t])) {
            $memo[$t] = [];
            for ($d = 1; $d <= 6; $d++) {
                foreach ($d === $bustFace ? [0 => 1.0] : $ends($t + $d) as $total => $p) {
                    $memo[$t][$total] = ($memo[$t][$total] ?? 0.0) + $p / 6;
                }
            }
        }
        return $memo[$t];
    };
    $all = [];
    foreach ($start as $t => $p) {
        foreach ($ends($t) as $total => $q) {
            $all[$total] = ($all[$total] ?? 0.0) + $p * $q;
        }
    }
    return $all;
}

/**
 * The best a player can do against a house whose final totals are $house, worked out exactly: what a game is worth to the player
 * per unit staked, and for each total whether to hold on it. A win gains `$win`, a tie nothing and a loss 1. Going past `$limit`
 * is worth `$beyond` (-1 for a bust, +1 where nothing the house can have beats it), and the face `$bustFace` busts the player at once.
 * With `$mustRoll` the player rolls once before holding is allowed.
 * @param array<int,float> $house @param array<int,float> $start the chances of each total the player starts from
 * @return array{0:float, 1:array<int,bool>}
 */
function bestHold(array $house, float $win, int $limit, float $beyond, int $bustFace, array $start, bool $mustRoll): array
{
    $hold = static function (int $t) use ($house, $win): float {
        $sum = 0.0;
        foreach ($house as $total => $p) {
            $sum += $p * ($total === 0 || $t > $total ? $win : ($t < $total ? -1.0 : 0.0));
        }
        return $sum;
    };
    $memo = [];
    $value = null;
    $roll = static function (int $t) use (&$value, $bustFace): float {
        $sum = 0.0;
        for ($d = 1; $d <= 6; $d++) {
            $sum += $d === $bustFace ? -1.0 : $value($t + $d);
        }
        return $sum / 6;
    };
    $value = static function (int $t) use (&$value, &$memo, $hold, $roll, $limit, $beyond): float {
        return $t > $limit ? $beyond : ($memo[$t] ??= max($hold($t), $roll($t)));
    };
    $worth = 0.0;
    foreach ($start as $t => $p) {
        $worth += $p * ($mustRoll ? $roll($t) : $value($t));
    }
    $holds = [];
    for ($t = 1; $t <= $limit; $t++) {
        $holds[$t] = $hold($t) >= $roll($t);
    }
    return [$worth, $holds];
}

// ---- what the games have in common
check('a stake is read from a form', [Rules::parseStake('12,500'), Rules::parseStake(' 7 '), Rules::parseStake(25), Rules::parseStake('999999999999')],
    [12500, 7, 25, 999_999_999_999]);
check('a stake is refused', array_map(static fn(mixed $x): ?int => Rules::parseStake($x), ['0', '-5', '1.5', '', 'abc', '1000000000000', null, ['x'], 0, 1.0]),
    array_fill(0, 10, null));
check('what a game returns, in tenths of the stake, rounded down', [Rules::back(100, 20), Rules::back(5, 25), Rules::back(5, 19), Rules::back(1, 19),
    Rules::back(999_999_999_999, 2000)], [200, 12, 9, 1, 199_999_999_999_800]);
check('six games, each with a name and its rules', array_map(static fn(string $c): array => [strlen($c::title()) > 3, strlen($c::about()) > 80], Rules::GAMES),
    array_fill_keys(['blackjack', 'dicejack', 'craps', 'roulette', 'slots', 'duel'], [true, true]));
check('a game by its key', [Rules::game('craps'), Rules::game('poker')], [Craps::class, null]);
check('dice out of range are refused', array_map(static function (int $at): string {
    try {
        Rules::pick(static fn(int $count): int => $at, 6);
        return 'accepted';
    } catch (RangeException) {
        return 'refused';
    }
}, [-1, 0, 5, 6]), ['refused', 'accepted', 'accepted', 'refused']);
$noMove = Rules::picker(new Rolls());
check('a move that does not fit is refused, with the moves that do', [refused(fn() => Blackjack::move(['you' => [0, 1], 'house' => [2, 3]], 'roll', $noMove)),
    refused(fn() => Duel::move(['you' => [], 'house' => 12], 'hold', $noMove)), refused(fn() => Slots::move([], 'hit', $noMove))],
    ['That move does not fit this game now. You can hit or stand.', 'That move does not fit this game now. You can roll.',
        'This game is played in one go: there is nothing to do but start it.']);

// ---- blackjack, dealt in a known order: the player's first card, the house's up card, the player's second, the house's hole card
$deck = new Deck();
$lost = play(Blackjack::class, $deck->draw('TS', 'KD', '7H', '9C'), ['stand']);
check('blackjack: dealt 17 against 19, the hand is open and the hole card is not shown', [$lost['turns'][0]['over'], $lost['turns'][0]['said'],
    str_contains(Blackjack::table($lost['turns'][0]['data']), '9 of clubs')],
    [false, 'You are dealt in. You hold 10 of spades and 7 of hearts (17). The house shows the King of diamonds and has one card face down.', false]);
check('blackjack: the house is on 19 and wins', [came($lost), $lost['last']['said']],
    [[true, 0, 0], 'You hold 10 of spades and 7 of hearts (17). The house holds King of diamonds and 9 of clubs (19). The house is higher.']);
$deck = new Deck();
check('blackjack: the house draws to 16, then draws again and busts', came(play(Blackjack::class, [...$deck->draw('TS', '6D', '8H', 'TC'), ...$deck->draw('KS')],
    ['stand'])), [true, 20, 0]);
$deck = new Deck();
check('blackjack: the house draws to 16 and stops on 19', came(play(Blackjack::class, [...$deck->draw('TS', '6D', '8H', 'TC'), ...$deck->draw('3S')], ['stand'])),
    [true, 0, 0]);
$deck = new Deck();
check('blackjack: equal totals tie', came(play(Blackjack::class, $deck->draw('9S', 'TD', '9H', '8C'), ['stand'])), [true, 10, 0]);
$deck = new Deck();
check('blackjack: the house stands on a soft 17', came(play(Blackjack::class, $deck->draw('TS', 'AD', '8H', '6C'), ['stand'])), [true, 20, 0]);
$deck = new Deck();
$bust = play(Blackjack::class, [...$deck->draw('TS', '5D', '6H', 'TC'), ...$deck->draw('KC')], ['hit']);
check('blackjack: hitting past 21 busts and loses', [came($bust), $bust['last']['said']], [[true, 0, 0], 'You draw the King of clubs. You hold 10 of spades, '
    . '6 of hearts and King of clubs (26). The house holds 5 of diamonds and 10 of clubs (15). That is a bust.']);
$deck = new Deck();
$hit = play(Blackjack::class, [...$deck->draw('2S', '9D', '3H', '8C'), ...$deck->draw('4C', '5D')], ['hit', 'hit', 'stand']);
check('blackjack: hits keep the hand open and a stand ends it', [array_column($hit['turns'], 'over'), $hit['turns'][1]['said'], came($hit)],
    [[false, false, false, true], 'You draw the 4 of clubs. You hold 2 of spades, 3 of hearts and 4 of clubs (9). The house shows the 9 of diamonds and has one card face down.',
        [true, 0, 0]]);
$deck = new Deck();
$twentyOne = play(Blackjack::class, [...$deck->draw('5S', '8D', '6H', '9C'), ...$deck->draw('TC')], ['hit']);
check('blackjack: 21 by hitting stands by itself and beats 17', [came($twentyOne), count($twentyOne['turns'])], [[true, 20, 0], 2]);
$deck = new Deck();
check('blackjack: a 21 of three cards ties the house\'s 21', came(play(Blackjack::class, [...$deck->draw('7S', '5D', '7H', '6C'), ...$deck->draw('7D'),
    ...$deck->draw('TC')], ['hit'])), [true, 10, 0]);
$deck = new Deck();
$natural = play(Blackjack::class, $deck->draw('AS', '9D', 'KH', '7C'));
check('blackjack: a blackjack pays 3 to 2 at once', [came($natural), $natural['last']['said']], [[true, 25, 0],
    'You hold Ace of spades and King of hearts (blackjack). The house holds 9 of diamonds and 7 of clubs (16). Blackjack for you.']);
$deck = new Deck();
check('blackjack: two blackjacks tie', came(play(Blackjack::class, $deck->draw('AS', 'KD', 'QH', 'AC'))), [true, 10, 0]);
$deck = new Deck();
check('blackjack: the house\'s blackjack takes the bet before the player moves', came(play(Blackjack::class, $deck->draw('9S', 'AD', '8H', 'KC'))), [true, 0, 0]);
check('blackjack: an ace counts 11 only while that does not bust', array_map(static fn(array $h): array => Blackjack::total($h),
    [[0, 5], [0, 13], [0, 9, 4], [0, 13, 26], [12, 11, 10], [0, 1]]), [[17, true], [12, true], [16, false], [13, true], [30, false], [13, true]]);
check('blackjack: every card has its own name', [Blackjack::name(0), Blackjack::name(9), Blackjack::name(12), Blackjack::name(17), Blackjack::name(51)],
    ['Ace of spades', '10 of spades', 'King of spades', '5 of hearts', 'King of clubs']);

// ---- dice blackjack: your two dice, then each roll you ask for, then (once you hold) the house's two dice and the ones it rolls on
$dice = play(DiceBlackjack::class, [...faces(4, 6, 5), ...faces(6, 6, 3, 4)], ['roll', 'hold']);
check('dice blackjack: start and a roll, then a hold that the house beats on 19', [array_column($dice['turns'], 'said'), came($dice)],
    [['You roll the dice. Your dice show 4 and 6 (10). Roll another or hold.', 'You roll a 5. Your dice show 4, 6 and 5 (15). Roll another or hold.',
        'You hold with 4, 6 and 5 (15). The house rolls 6, 6, 3 and 4 (19). The house is higher.'], [true, 0, 0]]);
check('dice blackjack: the house busts and a win pays 9 to 10', came(play(DiceBlackjack::class, [...faces(3, 3), ...faces(6, 6, 5, 6)], ['hold'])), [true, 19, 0]);
check('dice blackjack: a higher total wins', came(play(DiceBlackjack::class, [...faces(6, 6, 6, 1), ...faces(6, 6, 6)], ['roll', 'roll', 'hold'])), [true, 19, 0]);
check('dice blackjack: equal totals tie', came(play(DiceBlackjack::class, [...faces(6, 6, 6), ...faces(6, 6, 6)], ['roll', 'hold'])), [true, 10, 0]);
check('dice blackjack: going over 21 loses without the house rolling', came(play(DiceBlackjack::class, faces(6, 6, 6, 5), ['roll', 'roll'])), [true, 0, 0]);
$twentyOne = play(DiceBlackjack::class, [...faces(6, 6, 6, 3), ...faces(6, 6, 6)], ['roll', 'roll']);
check('dice blackjack: 21 holds by itself, and the house on 18 loses to it', [came($twentyOne), count($twentyOne['turns'])], [[true, 19, 0], 3]);
check('dice blackjack: a hold is allowed from the start, and a hit is not a move of this game',
    [came(play(DiceBlackjack::class, [...faces(1, 1), ...faces(6, 6, 6)], ['hold'])), refused(fn() => DiceBlackjack::move(['you' => [1, 2]], 'hit', $noMove))],
    [[true, 0, 0], 'That move does not fit this game now. You can roll or hold.']);

// ---- craps, played out in one move; each roll is two dice
check('craps: a 7 on the come-out wins', [came(play(Craps::class, faces(3, 4))), play(Craps::class, faces(3, 4))['last']['said']],
    [[true, 20, 0], 'Come-out roll: 3 + 4 = 7. A natural: you win.']);
check('craps: an 11 on the come-out wins', came(play(Craps::class, faces(5, 6))), [true, 20, 0]);
check('craps: a 2, a 3 and a 12 on the come-out lose', [came(play(Craps::class, faces(1, 1))), came(play(Craps::class, faces(1, 2))), came(play(Craps::class, faces(6, 6)))],
    [[true, 0, 0], [true, 0, 0], [true, 0, 0]]);
$point = play(Craps::class, faces(4, 4, 3, 3, 5, 6, 6, 2));
check('craps: a point is made when it comes up again before a 7', [came($point), $point['last']['said']], [[true, 20, 0],
    'Come-out roll: 4 + 4 = 8. The point is 8. Then you roll 6, 11 and 8: you make your point.']);
$sevenOut = play(Craps::class, faces(2, 2, 6, 6, 3, 4));
check('craps: a 7 before the point loses', [came($sevenOut), $sevenOut['last']['said']], [[true, 0, 0],
    'Come-out roll: 2 + 2 = 4. The point is 4. Then you roll 12 and 7: the 7 came before your point, so you lose.']);
// A come-out of 8 and then 2 for ever never settles, and the game stops instead of rolling for ever
$rolled = 0;
try {
    Craps::start(static function (int $count) use (&$rolled): int {
        return ++$rolled <= 2 ? 3 : 0;
    }, []);
    $stopped = 'settled';
} catch (RangeException) {
    $stopped = 'stopped';
}
check('craps: dice that never settle are stopped', [$stopped, $rolled], ['stopped', 2 + 2 * 1000]);

// ---- roulette: a wheel of 38 pockets, 0 and 00 being the pockets 0 and 37
$bets = [];
foreach (Roulette::bets() as $bet) {
    $bets[$bet['type']] = [$bet['pays'], count($bet['options'])];
}
check('roulette: eight kinds of bet, from 1 to 1 up to 35 to 1, and what each may be placed on', $bets,
    ['straight' => [35, 38], 'split' => [17, 57], 'street' => [11, 12], 'corner' => [8, 22], 'dozen' => [2, 3], 'column' => [2, 3], 'colour' => [1, 2], 'parity' => [1, 2]]);
check('roulette: a bet is read from a form', [Roulette::bet(['type' => 'split', 'pick' => '8-9']), Roulette::bet(['type' => 'straight', 'pick' => '00']),
    Roulette::bet(['type' => 'corner', 'pick' => '32'])], [['type' => 'split', 'pick' => '8-9'], ['type' => 'straight', 'pick' => '00'], ['type' => 'corner', 'pick' => '32']]);
$notAllowed = ['That choice is not on the table for this kind of bet.'];
check('roulette: bets that are not on the table are refused', array_map(static fn(array $b): string => refused(fn() => Roulette::bet($b)), [
    ['type' => 'straight', 'pick' => '37'], ['type' => 'split', 'pick' => '3-4'], ['type' => 'split', 'pick' => '1-3'], ['type' => 'street', 'pick' => '2'],
    ['type' => 'corner', 'pick' => '3'], ['type' => 'dozen', 'pick' => '4'], ['type' => 'colour', 'pick' => 'green'], ['type' => 'parity', 'pick' => 'zero'],
    ['type' => 'straight', 'pick' => ['1']], ['type' => 'straight'], ['type' => 'poker', 'pick' => '1'], ['pick' => '1'], ['type' => ['x'], 'pick' => '1'],
]), array_merge(array_fill(0, 10, $notAllowed[0]), array_fill(0, 3, 'Choose the kind of bet you want to make.')));
$covered = [];
foreach ([['straight', '17'], ['straight', '00'], ['split', '8-9'], ['split', '8-11'], ['street', '7'], ['corner', '8'], ['dozen', '2'], ['column', '3'],
    ['colour', 'red'], ['colour', 'black'], ['parity', 'odd'], ['parity', 'even']] as [$type, $pick]) {
    $covered[] = Roulette::covers($type, $pick);
}
check('roulette: the numbers each bet wins on', [$covered[0], $covered[1], $covered[2], $covered[3], $covered[4], $covered[5], $covered[6][0] . '-' . end($covered[6]),
    $covered[7], count($covered[8]), count($covered[9]), $covered[10][0] . '-' . end($covered[10]), $covered[11][0] . '-' . end($covered[11])],
    [[17], [37], [8, 9], [8, 11], [7, 8, 9], [8, 9, 11, 12], '13-24', [3, 6, 9, 12, 15, 18, 21, 24, 27, 30, 33, 36], 18, 18, '1-35', '2-36']);
check('roulette: 17 is black, 19 is red, 0 and 00 are neither', [in_array(17, Roulette::covers('colour', 'red'), true), in_array(19, Roulette::covers('colour', 'red'), true),
    in_array(0, Roulette::covers('colour', 'black'), true), in_array(37, Roulette::covers('colour', 'black'), true)], [false, true, false, false]);
$spin = static fn(string $type, string $pick, int $pocket): array => play(Roulette::class, spots($pocket), [], ['type' => $type, 'pick' => $pick]);
check('roulette: a single number wins 35 to 1', [came($spin('straight', '17', 17)), $spin('straight', '17', 17)['last']['said']],
    [[true, 360, 0], 'The ball lands on black 17. Your bet: Single number, 17. That bet pays 35 to 1.']);
check('roulette: each kind of bet pays its odds', [came($spin('split', '8-9', 9))[1], came($spin('street', '7', 8))[1], came($spin('corner', '8', 12))[1],
    came($spin('dozen', '2', 24))[1], came($spin('column', '3', 36))[1], came($spin('colour', 'red', 19))[1], came($spin('parity', 'even', 2))[1]],
    [180, 120, 90, 30, 30, 20, 20]);
check('roulette: the 0 and the 00 beat every outside bet', array_map(static fn(int $pocket): array => [came($spin('colour', 'red', $pocket))[1], came($spin('colour', 'black', $pocket))[1],
    came($spin('parity', 'odd', $pocket))[1], came($spin('parity', 'even', $pocket))[1], came($spin('dozen', '1', $pocket))[1], came($spin('column', '1', $pocket))[1]],
    [0, 37]), [[0, 0, 0, 0, 0, 0], [0, 0, 0, 0, 0, 0]]);
check('roulette: the wheel names its pockets', [$spin('straight', '0', 0)['last']['said'], $spin('straight', '00', 37)['last']['said']],
    ['The ball lands on green 0. Your bet: Single number, 0. That bet pays 35 to 1.', 'The ball lands on green 00. Your bet: Single number, 00. That bet pays 35 to 1.']);
// Every bet that can be placed, on every pocket the wheel has: each returns 36 times its stake over the 38 pockets, 2 in 38 short of fair
$edge = [];
foreach (Roulette::bets() as $bet) {
    foreach (array_keys($bet['options']) as $pick) {
        $total = 0;
        for ($pocket = 0; $pocket < Roulette::POCKETS; $pocket++) {
            $total += came($spin($bet['type'], (string)$pick, $pocket))[1];
        }
        $edge[$bet['type']][$total] = ($edge[$bet['type']][$total] ?? 0) + 1;
    }
}
check('roulette: every bet returns 36 of 38 stakes over the wheel, so the house is ahead by 2 in 38', array_map(static fn(array $totals): array => array_keys($totals), $edge),
    array_fill_keys(array_keys($bets), [360]));

// ---- slots: three reels of 20 stops
check('slots: the reel has 20 stops of six kinds', array_count_values(Slots::STRIP), ['cherry' => 6, 'lemon' => 5, 'plum' => 4, 'bell' => 2, 'star' => 2, 'crown' => 1]);
check('slots: three crowns pay 200 times', [came(play(Slots::class, spots(11, 11, 11))), play(Slots::class, spots(11, 11, 11))['last']['said']],
    [[true, 2000, 0], 'The reels stop on crown, crown and crown. Three crowns pay 200 times your bet.']);
check('slots: three of a kind by its symbol', [came(play(Slots::class, spots(0, 3, 6)))[1], came(play(Slots::class, spots(1, 5, 9)))[1], came(play(Slots::class, spots(2, 8, 13)))[1],
    came(play(Slots::class, spots(4, 15, 4)))[1], came(play(Slots::class, spots(7, 18, 7)))[1]], [70, 100, 150, 250, 500]);
check('slots: exactly two cherries pay 2 times, in any place', [play(Slots::class, spots(0, 3, 1))['last']['said'], came(play(Slots::class, spots(0, 1, 3)))[1],
    came(play(Slots::class, spots(1, 0, 3)))[1]], ['The reels stop on cherry, cherry and lemon. Two cherries pay 2 times your bet.', 20, 20]);
check('slots: one cherry, or no match, pays nothing', [came(play(Slots::class, spots(0, 1, 2))), play(Slots::class, spots(0, 1, 2))['last']['said'], came(play(Slots::class, spots(1, 2, 4)))[1]],
    [[true, 0, 0], 'The reels stop on cherry, lemon and plum. No win this time.', 0]);
$paid = 0;
foreach (Slots::STRIP as $a) {
    foreach (Slots::STRIP as $b) {
        foreach (Slots::STRIP as $c) {
            $paid += Slots::pays([$a, $b, $c]);
        }
    }
}
check('slots: of the 8,000 ways the reels stop, the table pays 75,460 tenths of a stake each, so the house keeps 5.675%', [$paid, $paid / (8000 * Rules::PUSH)], [75460, 0.94325]);

// ---- the dice duel: the house's rolls come first (a 1 busts it, and it stops on 10 or more), then the player's
$duel = play(Duel::class, [...faces(4, 6), ...faces(4)], ['roll', 'hold']);
check('duel: the house keeps its total out of sight, the player rolls and holds below it and loses', [array_column($duel['turns'], 'said'), came($duel)],
    [['The house has had its turn, and kept its total to itself. You have not rolled yet. Roll to start your total.', 'You roll a 4. You have rolled 4, a total of 4. Roll again or hold.',
        'You hold with 4. The house had 10: yours is lower.'], [true, 0, 0]]);
check('duel: a higher total wins 1 to 1', came(play(Duel::class, [...faces(6, 5), ...faces(6, 6)], ['roll', 'roll', 'hold'])), [true, 20, 0]);
check('duel: the same total ties', came(play(Duel::class, [...faces(4, 6), ...faces(5, 5)], ['roll', 'roll', 'hold'])), [true, 10, 0]);
check('duel: a house that rolled a 1 is bust, and any total wins', [came(play(Duel::class, [...faces(1), ...faces(2)], ['roll', 'hold'])),
    play(Duel::class, [...faces(1), ...faces(2)], ['roll', 'hold'])['last']['said']], [[true, 20, 0], 'You hold with 2. The house had gone bust, so you win.']);
check('duel: a house that rolls several times stops on 10 or more', play(Duel::class, faces(2, 3, 5))['turns'][0]['data']['house'], 10);
check('duel: a 1 busts the player', [came(play(Duel::class, [...faces(6, 6), ...faces(3, 1)], ['roll', 'roll'])), play(Duel::class, [...faces(6, 6), ...faces(1)], ['roll'])['last']['said']],
    [[true, 0, 0], 'You roll a 1 and bust. The house had 12.']);
check('duel: holding before the first roll is refused', refused(fn() => play(Duel::class, faces(6, 6), ['hold'])),
    'That move does not fit this game now. You can roll.');

// ---- the house is ahead in every game
// Craps, exactly: the pass line wins 244 times in 495
$ways = array_fill(2, 11, 0);
for ($a = 1; $a <= 6; $a++) {
    for ($b = 1; $b <= 6; $b++) {
        $ways[$a + $b]++;
    }
}
$wins = 0.0;
foreach ($ways as $total => $n) {
    $first = Craps::comeOut($total);
    if ($first !== null) {
        $wins += $first ? $n / 36 : 0.0;
        continue;
    }
    $made = array_sum(array_map(static fn(int $t): int => Craps::point($total, $t) === true ? $ways[$t] : 0, array_keys($ways)));
    $lost = array_sum(array_map(static fn(int $t): int => Craps::point($total, $t) === false ? $ways[$t] : 0, array_keys($ways)));
    $wins += $n / 36 * $made / ($made + $lost);
}
check('craps: the pass line wins 244 times in 495, so the house is ahead by 7 in 495', [abs($wins - 244 / 495) < 1e-12, abs(1 - 2 * $wins - 7 / 495) < 1e-12], [true, true]);
check('craps: the same, measured over 200,000 games with a seeded generator', abs(average(Craps::class, static fn(array $d): string => 'none', 200_000, 3) + 7 / 495) < 0.012, true);

// Dice blackjack, exactly, against a player who always makes the best choice
$twoDice = [];
for ($a = 1; $a <= 6; $a++) {
    for ($b = 1; $b <= 6; $b++) {
        $twoDice[$a + $b] = ($twoDice[$a + $b] ?? 0.0) + 1 / 36;
    }
}
[$worth, $holds] = bestHold(houseEnds($twoDice, DiceBlackjack::HOUSE_STANDS, DiceBlackjack::TARGET, 0), DiceBlackjack::WIN / Rules::PUSH - 1, DiceBlackjack::TARGET, -1.0, 0,
    $twoDice, false);
check('dice blackjack: with the best play the house is ahead by 1.55%', [$worth < 0, round(-$worth, 4)], [true, 0.0155]);
check('dice blackjack: the best play holds on 19 or more', array_keys(array_filter($holds)), [19, 20, 21]);
$measured = average(DiceBlackjack::class, static fn(array $d): string => ($holds[array_sum($d['you'])] ?? true) ? 'hold' : 'roll', 100_000, 5);
check('dice blackjack: played by the game\'s own rules, the best play measures the same edge', [abs($measured - $worth) < 0.015, $measured < 0], [true, true]);

// The dice duel, exactly
[$worth, $holds] = bestHold(houseEnds([0 => 1.0], Duel::HOUSE_STOPS, PHP_INT_MAX, 1), 1.0, Duel::HOUSE_STOPS + 5, 1.0, 1, [0 => 1.0], true);
check('duel: with the best play the house is ahead by 2.01%', [$worth < 0, round(-$worth, 4)], [true, 0.0201]);
check('duel: the best play holds from 13', array_keys(array_filter($holds)), [13, 14, 15]);
$measured = average(Duel::class, static fn(array $d): string => $d['you'] !== [] && ($holds[array_sum($d['you'])] ?? true) ? 'hold' : 'roll', 100_000, 7);
check('duel: played by the game\'s own rules, the best play measures the same edge', [abs($measured - $worth) < 0.015, $measured < 0], [true, true]);

// Blackjack, measured: the best hit-or-stand play there is (what to do by the total and the house's up card), over 150,000 hands
$basic = static function (array $d): string {
    [$total, $soft] = Blackjack::total($d['you']);
    $up = min($d['house'][0] % 13 + 1, 10);
    $ace = $d['house'][0] % 13 === 0;
    $hit = match (true) {
        $soft => $total <= 17 || ($total === 18 && ($up >= 9 || $ace)),
        $total <= 11 => true,
        $total >= 17 => false,
        $total === 12 => $up < 4 || $up > 6,
        default => $up > 6 || $ace || $up < 2,
    };
    return $hit ? 'hit' : 'stand';
};
$measured = average(Blackjack::class, $basic, 150_000, 11);
check('blackjack: with the best hit-or-stand play the house is ahead by about 2%', [$measured < -0.01, $measured > -0.035], [true, true]);
$alwaysStand = average(Blackjack::class, static fn(array $d): string => 'stand', 40_000, 13);
$houseCopy = average(Blackjack::class, static fn(array $d): string => Blackjack::total($d['you'])[0] < 17 ? 'hit' : 'stand', 60_000, 17);
check('blackjack: standing at once, or copying the house, leaves the house ahead too', [$alwaysStand < 0, $houseCopy < 0], [true, true]);
// Roulette and slots were worked out over every outcome above (2 in 38 short of fair, and 94.325%)

// ---- Corner Kings turns the casino on: 5 minutes a game, a top bet of 2.5% of a vendor's cash, nothing for a vendor who is broke
$ck = \RealmForge\Engine\EmpireFamily::ruleset('cornerkings', $dir);
$entry = $ck->feature('modules')['casino'] ?? null;
check('cornerkings: its casino entry', $entry, ['resource' => 'cash', 'max_stake_share' => 0.025, 'turns' => 5]);
$limits = \RealmForge\Core\ModuleLimits::of('casino', $ck->feature('modules'));
check('cornerkings: a game costs 5 turns and the day runs on minutes', [$limits?->turns, \RealmForge\Engine\DayClock::of($ck)->unit, $limits?->resource, $limits?->maxShare, $limits?->daily],
    [5, 'minutes', 'cash', 0.025, null]);
check('cornerkings: the top bet is 2.5% of the vendor\'s cash, rounded down; a vendor with under 40 has none', array_map(static fn(int $cash): ?int => $limits?->cap($cash),
    [1000, 40, 39, 0, 100000]), [25, 1, 0, 0, 2500]);

// ---- the module in a game, on a throw-away database (RealmForge 0.5's module API 2)
if (!interface_exists(\RealmForge\Core\ModuleHost::class)) {
    echo "skipped: the module needs RealmForge's module API 2, and this engine has none\n";
    finish();
}
foreach (['TestCase', 'DbTestCase'] as $helper) {
    if (!is_file("$engine/tests/php/$helper.php")) {
        echo "skipped: this engine has no tests/php/$helper.php to build a test database with\n";
        finish();
    }
    require_once "$engine/tests/php/$helper.php";
}

use RealmForge\Core\Clock;
use RealmForge\Core\Config;
use RealmForge\Core\Database;
use RealmForge\Core\GameError;
use RealmForge\Core\Lang;
use RealmForge\Core\Modules;
use RealmForge\Core\Rulesets;
use RealmForge\Core\View;
use RealmForge\Engine\EmpireFamily;
use RealmForge\Engine\Game as EngineGame;
use RealmForge\Rulesets\Cornerkings\CornerKingsRuleset;
use RealmForge\Services\Migrator;
use RealmForge\Tests\DbTestCase;

$server = DbTestCase::serverSettings();
$name = $server === null ? ['skip' => 'database checks need RF_TEST_DB_USER (and RF_TEST_DB_HOST, RF_TEST_DB_PORT, RF_TEST_DB_PASS)']
    : DbTestCase::createDatabase();
if (is_array($name)) {
    echo 'skipped: ' . $name['skip'] . "\n";
    if (getenv('RF_TEST_DB_REQUIRED') !== false) {
        check('a test database is available (RF_TEST_DB_REQUIRED is set)', false, true);
    }
    finish();
}
register_shutdown_function(static fn() => DbTestCase::dropDatabase($name));

// Keep the checks away from the engine checkout's own local settings
putenv('REALMFORGE_LOCAL_CONFIG=' . sys_get_temp_dir() . '/realmforge_test_no_local_config.php');
putenv('REALMFORGE_SETUP_KEEP=1');
$config = Config::load();
$config['database'] = $server + ['database' => $name, 'configured' => true];
$config['game']['ruleset'] = 'cornerkings';
$db = new Database($config);
// the engine's own ruleset builds the schema: hearthvale from 0.7, demo before it
$schemaKey = is_dir("$engine/rulesets/hearthvale") ? 'hearthvale' : 'demo';
check('test database built', (new Migrator($db, $schemaKey))->migrate()['success'], true);

$clock = new Clock(1_800_000_000);
$dice = new Rolls();
$game = new EngineGame($db, $ck, $config, $clock, $dice);
$roundId = $game->rounds->start('Round 1', 30);
$users = [];
$empires = [];
foreach (['alice' => 'Alice\'s Tacos', 'bob' => 'Bob\'s Buns', 'carol' => 'Carol\'s Crepes', 'dave' => 'Dave\'s Dumplings', 'erin' => null] as $who => $empireName) {
    $users[$who] = $game->players->register($who, "$who@example.test", 'password-123');
    $empires[$who] = $empireName === null ? 0 : $game->empires->create($roundId, $users[$who], $empireName, [])->id;
}

$moduleList = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'cornerkings');
check('manifest has no problems', $moduleList->manifest('casino')[1], []);
$moduleList->install('casino');
$moduleList->enable('casino');
$casino = $moduleList->boot($game)['casino'] ?? null;
check('module loaded', $casino !== null, true);
if ($casino === null) {
    finish();
}
check('the module made its one table', count($db->fetchAll("SHOW TABLES LIKE 'mod\\_casino\\_%'")), 1);
$sql = (string)file_get_contents("$modules/casino/migrations/0001_casino.sql");
preg_match_all('/^\s*(?:CREATE TABLE(?: IF NOT EXISTS)?|ALTER TABLE|DROP TABLE(?: IF EXISTS)?|INSERT INTO|UPDATE|DELETE FROM)\s+`?(\w+)/mi', $sql, $named);
check('migration touches no table but its own', array_values(array_unique($named[1])), ['mod_casino_games']);

// It sets needs_ruleset_entry, so a ruleset with no modules.casino entry doesn't load it (engines that read the key)
$manifest = $moduleList->manifest('casino')[0];
check('manifest needs a ruleset entry, for empire games, in the Economy group', [$manifest['needs_ruleset_entry'] ?? false, $manifest['families'], $manifest['category'], $manifest['api']],
    [true, ['empire'], 'Economy', 2]);
check('manifest lists a switch for each game', array_keys($manifest['settings']), array_keys(Rules::GAMES));
if (method_exists(Modules::class, 'offReason')) {
    $shires = new EngineGame($db, EmpireFamily::ruleset('shires', $dir), $config, $clock, $dice);
    $shireModules = new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'shires');
    check('not loaded where the ruleset has no entry', isset($shireModules->boot($shires)['casino']), false);
}
$switches = array_fill_keys(array_keys(Rules::GAMES), true);
check('every game is on until the admin switches it off', $moduleList->settings('casino'), $switches);

$cash = static fn(string $who): int => $game->store->load($empires[$who])->state->resource('cash');
$minutes = static fn(string $who): int => $game->store->load($empires[$who])->turns;
$setCash = static fn(string $who, int $n) => $db->execute("INSERT INTO empire_resources (empire_id, item_key, amount) VALUES (:e, 'cash', :a)
    ON DUPLICATE KEY UPDATE amount = :b", ['e' => $empires[$who], 'a' => $n, 'b' => $n]);
$setMinutes = static fn(string $who, int $n) => $db->execute('UPDATE empires SET turns = :t WHERE empire_id = :e', ['t' => $n, 'e' => $empires[$who]]);
$rows = static fn(string $who): array => array_map(static fn(array $r): array => [$r['game'], (int)$r['stake'], $r['back'] === null ? null : (int)$r['back'], $r['moves']],
    $db->fetchAll('SELECT game, stake, back, moves FROM mod_casino_games WHERE empire_id = :e ORDER BY game_id', ['e' => $empires[$who]]));
$kept = static fn(string $who): int => (int)$db->fetchValue("SELECT COUNT(*) FROM module_state WHERE module = 'casino' AND owner_key = :o AND name = 'open'",
    ['o' => 'empire:' . $empires[$who]]);
$page = static fn(?string $who): array => $casino->pageData($who === null ? null : $users[$who]);
$start = static fn(string $who, string $kind, int $stake, array $bet = []): array => $casino->start($users[$who], $kind, $stake, $bet);
$move = static fn(string $who, string $action): array => $casino->move($users[$who], $action);
$summary = static fn(array $done): array => [$done['kind'], $done['stake'], $done['net'], $done['balance'], $done['turns'], $done['result']['over'], $done['result']['profit']];

// Before anything: a visitor sees the games and no forms; a vendor has 1,000 cash and a top bet of 25
check('page for a visitor', array_intersect_key($page(null), array_flip(['resource', 'empire', 'held', 'open', 'recent'])),
    ['resource' => 'cash', 'empire' => false, 'held' => 0, 'open' => null, 'recent' => []]);
check('page: six games, all on', array_column($page('alice')['games'], 'on', 'key'), $switches);
check('page for a vendor: 1,000 cash, a top bet of 25 and 5 minutes a game', array_intersect_key($page('alice'), array_flip(['empire', 'held', 'top', 'cost', 'open'])),
    ['empire' => true, 'held' => 1000, 'top' => 25, 'cost' => 5, 'open' => null]);
check('an evening is 540 minutes', $minutes('alice'), 540);

// ---- a game over in one move: the host takes 5 minutes and settles once
$dice->queue(...spots(11, 11, 11));
$done = $start('alice', 'slots', 10);
check('slots: three crowns on a bet of 10', [$summary($done), $done['result']['said'], $done['result']['back']],
    [['slots', 10, 1990, 2990, 5, true, 1990], 'The reels stop on crown, crown and crown. Three crowns pay 200 times your bet.', 2000]);
check('slots: 5 minutes gone, the winnings in', [$minutes('alice'), $cash('alice'), $rows('alice'), $dice->left()], [535, 2990, [['slots', 10, 2000, '']], 0]);
check('the bet is capped at 2.5% of what the vendor holds now, so 74 and not 75', [$page('alice')['top'], refused(fn() => $start('alice', 'slots', 75))], [74, 'stake_too_high']);
check('a refused bet takes nothing: no cash, no minutes, no line', [$cash('alice'), $minutes('alice'), count($rows('alice'))], [2990, 535, 1]);
$dice->queue(...spots(0));
$done = $start('alice', 'roulette', 74, ['type' => 'straight', 'pick' => '17']);
check('roulette: a single number that loses', [$summary($done), $done['result']['said']],
    [['roulette', 74, -74, 2916, 5, true, -74], 'The ball lands on green 0. Your bet: Single number, 17. That bet loses.']);
check('roulette: a bet that is not on the table is refused before anything is taken', [array_map(static fn(array $b): string => refused(fn() => $start('alice', 'roulette', 10, $b)),
    [['type' => 'colour', 'pick' => 'green'], ['type' => 'split', 'pick' => '3-4'], []]), $cash('alice'), $minutes('alice')],
    [array_fill(0, 2, 'That choice is not on the table for this kind of bet.') + [2 => 'Choose the kind of bet you want to make.'], 2916, 530]);
check('a game the casino does not have, and a bet that is not a number', [refused(fn() => $start('alice', 'poker', 10)), refused(fn() => $start('alice', 'slots', 0)),
    refused(fn() => $start('erin', 'slots', 10))], ['Pick a game from the list.', 'bad_stake', 'no_empire']);
check('a vendor with no empire has no page', [$page('erin')['empire'], $page('erin')['held']], [false, 0]);

// ---- a game that goes on: blackjack. Its bet is taken at the deal, the cards are kept out of sight, and hitting costs no minutes
$deck = new Deck();
$dice->queue(...$deck->draw('TS', '6D', '6H', 'TC'));
$done = $start('alice', 'blackjack', 40);
check('blackjack: dealt 16 against a 10 showing, the bet is taken at once', [$summary($done), $cash('alice'), $minutes('alice'), $rows('alice')[2]],
    [['blackjack', 40, -40, 2876, 5, false, 0], 2876, 525, ['blackjack', 40, null, 'hit,stand']]);
$shown = (string)$db->fetchValue('SELECT shown FROM mod_casino_games WHERE empire_id = :e AND back IS NULL', ['e' => $empires['alice']]);
check('blackjack: the table shows the up card and keeps the hole card out of sight', [$shown, str_contains($shown, '10 of clubs'), $kept('alice')],
    ['You hold 10 of spades and 6 of hearts (16). The house shows the 6 of diamonds and has one card face down.', false, 1]);
check('blackjack: the page shows the game on the table, with its moves', [$page('alice')['open']['title'], $page('alice')['open']['stake'], $page('alice')['open']['actions']],
    ['Blackjack', 40, ['hit' => 'Hit', 'stand' => 'Stand']]);
check('a second game is refused while one is on the table, and takes nothing', [refused(fn() => $start('alice', 'slots', 10)), refused(fn() => $start('alice', 'blackjack', 10)),
    $cash('alice'), $minutes('alice'), count($rows('alice'))], ['You still have a game on the table. Finish it before you start another.',
    'You still have a game on the table. Finish it before you start another.', 2876, 525, 3]);
check('a move that does not fit the game is refused and changes nothing', [refused(fn() => $move('alice', 'roll')), refused(fn() => $move('alice', 'hold')),
    $rows('alice')[2], $kept('alice')], ['That move does not fit this game now. You can hit or stand.', 'That move does not fit this game now. You can hit or stand.',
    ['blackjack', 40, null, 'hit,stand'], 1]);
$settings = $moduleList->settings('casino');
check('the admin switches slots off', $moduleList->saveSettings('casino', ['slots' => false] + $settings), []);
check('a game that is switched off cannot be started, though one on the table can be finished', [refused(fn() => $start('bob', 'slots', 1)), $page('alice')['games'][4]['on']],
    ['Slots is closed right now.', false]);
$dice->queue(...$deck->draw('KC'));
$done = $move('alice', 'hit');
check('blackjack: a hit past 21 loses the bet already taken, and costs no minutes', [$summary($done), $done['result']['said'], $cash('alice'), $minutes('alice'), $kept('alice')],
    [['move', 0, 0, 2876, 0, true, -40], 'You draw the King of clubs. You hold 10 of spades, 6 of hearts and King of clubs (26). The house holds 6 of diamonds and 10 of clubs (16). That is a bust.',
        2876, 525, 0]);
check('blackjack: the line is closed with what came back', array_slice($rows('alice'), 2), [['blackjack', 40, 0, '']]);
check('a move with no game on the table is refused', refused(fn() => $move('alice', 'hit')), 'You have no game on the table. Start one first.');
check('the admin switches slots on', $moduleList->saveSettings('casino', $settings), []);

$deck = new Deck();
$dice->queue(...$deck->draw('AS', '9D', 'KH', '7C'));
$done = $start('alice', 'blackjack', 20);
check('blackjack: a blackjack on the deal settles in the one move, 3 to 2', [$summary($done), $cash('alice'), $minutes('alice'), $kept('alice')],
    [['blackjack', 20, 30, 2906, 5, true, 30], 2906, 520, 0]);
$deck = new Deck();
$dice->queue(...$deck->draw('9S', 'TD', '9H', '8C'));
$start('alice', 'blackjack', 30);
$done = $move('alice', 'stand');
check('blackjack: standing on 18 against 18 gives the bet back', [$summary($done), $cash('alice'), $minutes('alice')], [['move', 0, 30, 2906, 0, true, 0], 2906, 515]);

// ---- dice blackjack and the dice duel, over several moves
$dice->queue(...faces(4, 6));
$start('alice', 'dicejack', 10);
$dice->queue(...faces(5));
$move('alice', 'roll');
$dice->queue(...faces(6, 6, 3, 4));
$done = $move('alice', 'hold');
check('dice blackjack: 15 against the house\'s 19 loses the bet', [$summary($done), $cash('alice'), $minutes('alice'), $dice->left()], [['move', 0, 0, 2896, 0, true, -10], 2896, 510, 0]);
$dice->queue(...faces(3, 4));
$done = $start('alice', 'craps', 10);
check('craps: a 7 on the come-out wins at once', [$summary($done), $cash('alice'), $minutes('alice')], [['craps', 10, 10, 2906, 5, true, 10], 2906, 505]);
$dice->queue(...faces(6, 5));
$start('alice', 'duel', 10);
check('duel: holding before a roll is refused, and the house\'s total is not on the page', [refused(fn() => $move('alice', 'hold')),
    str_contains($page('alice')['open']['shown'], '11'), $page('alice')['open']['actions']], ['That move does not fit this game now. You can roll.', false, ['roll' => 'Roll']]);
$dice->queue(...faces(4));
$move('alice', 'roll');
check('duel: after a roll the player may hold', $page('alice')['open']['actions'], ['roll' => 'Roll', 'hold' => 'Hold']);
$done = $move('alice', 'hold');
check('duel: holding on 4 against the house\'s 11 loses', [$summary($done), $done['result']['said'], $cash('alice')], [['move', 0, 0, 2896, 0, true, -10],
    'You hold with 4. The house had 11: yours is lower.', 2896]);

// ---- a vendor with too little cash is locked out
$setCash('bob', 39);
check('a vendor with 39 cash has no top bet, and cannot place one', [$page('bob')['top'], refused(fn() => $start('bob', 'slots', 1))], [0, 'stake_too_high']);
check('and loses no minutes for trying', $minutes('bob'), 540);
$setCash('bob', 40);
check('with 40 cash the top bet is 1', [$page('bob')['top'], refused(fn() => $start('bob', 'slots', 2))], [1, 'stake_too_high']);
$dice->queue(...spots(0, 1, 2));
$done = $start('bob', 'slots', 1);
check('and 1 is a bet', [$summary($done), $cash('bob'), $minutes('bob')], [['slots', 1, -1, 39, 5, true, -1], 39, 535]);
// 39 cash is under the 60 at which a vendor with no stand and no cooks is out of business, so the game now turns bob away itself
check('then bob is out of business, with a top bet of 0', [$page('bob')['top'], refused(fn() => $start('bob', 'slots', 1))], [0, 'empire_out']);

// ---- minutes: a game needs 5 to start, and the moves after it need none
$setMinutes('carol', 4);
check('4 minutes are too few for a game', [refused(fn() => $start('carol', 'slots', 10)), $minutes('carol'), $cash('carol'), count($rows('carol'))], ['no_turns', 4, 1000, 0]);
$setMinutes('carol', 5);
$deck = new Deck();
$dice->queue(...$deck->draw('TS', '9D', '6H', '8C'));
$start('carol', 'blackjack', 10);
check('5 minutes buy a game and leave none', $minutes('carol'), 0);
$dice->queue(...$deck->draw('2C'));
$done = $move('carol', 'hit');
check('with no minutes left the game can still be played on', [$done['turns'], $done['result']['over'], $minutes('carol')], [0, false, 0]);
$done = $move('carol', 'stand');
check('and finished: 18 against 17 wins', [$done['result']['over'], $done['result']['profit'], $cash('carol')], [true, 10, 1010]);

// ---- the ruleset's cap on moves a day counts every move, a hit too
$def = Rulesets::load('cornerkings', $dir);
$def['modules']['casino']['daily'] = 3;
$limited = new EngineGame($db, new CornerKingsRuleset($def), $config, $clock, $dice);
$limitedCasino = (new Modules($db, $clock, ['modules' => ['dir' => $modules, 'verify' => false]], 'empire', 'cornerkings'))->boot($limited)['casino'];
$deck = new Deck();
$dice->queue(...$deck->draw('5S', 'TD', '6H', 'TC'));
$limitedCasino->start($users['dave'], 'blackjack', 10);
$dice->queue(...$deck->draw('2C'));
$limitedCasino->move($users['dave'], 'hit');
$dice->queue(...$deck->draw('3C'));
$limitedCasino->move($users['dave'], 'hit');
check('a limit of 3 moves a day is used up by a deal and two hits', refused(fn() => $limitedCasino->move($users['dave'], 'stand')), 'daily_limit');
$done = $casino->move($users['dave'], 'stand');
check('(the game\'s own entry has no limit, so the hand is finished there, lost to the house\'s 20)', [$done['result']['over'], $done['result']['profit']], [true, -10]);

// ---- the page: forms for a vendor, none for a visitor, a note for a vendor who is broke, the game on the table
$tmp = sys_get_temp_dir() . '/rf-casino-' . getmypid();
@mkdir("$tmp/engine", 0777, true);
@mkdir("$tmp/cornerkings", 0777, true);
copy("$engine/lang/engine/en.php", "$tmp/engine/en.php");
copy("$dir/cornerkings/lang/en.php", "$tmp/cornerkings/en.php");
$csrf = new class {
    public function field(): string
    {
        return '<input type="hidden" name="csrf" value="x">';
    }
};
$view = (new View([], null))->withDir("$modules/casino/views");
$show = static fn(?string $who): string => $view->render('casino', $page($who) + ['lang' => new Lang('cornerkings', 'en', $tmp), 'csrf' => $csrf], null);
$visitor = $show(null);
$player = $show('alice');
check('page: a visitor and a vendor with no empire are told what they need, and get no forms', [str_contains($visitor, 'You need a vendor in this round to play'),
    str_contains($visitor, '<form'), str_contains($show('erin'), '<form')], [true, false, false]);
check('page: six forms with a bet each, and roulette\'s eight kinds of bet', [substr_count($player, 'name="stake"'), substr_count($player, 'name="type"'),
    substr_count($player, 'name="pick['), substr_count($player, 'name="csrf"')], [6, 8, 8, 6]);
check('page: what a vendor holds, the top bet and what a game costs', [str_contains($player, '2,896'), str_contains($player, '72'), str_contains($player, 'A game costs')],
    [true, true, true]);
check('page: the latest games', [str_contains($player, 'Your latest games'), str_contains($player, 'Dice duel'), str_contains($player, 'The house had 11')], [true, true, true]);
check('page: a vendor who is broke is told the tables are closed, and sees no forms', [str_contains($show('bob'), 'closed to you'), str_contains($show('bob'), '<form')], [true, false]);
$deck = new Deck();
$dice->queue(...$deck->draw('TS', '6D', '6H', 'QC'));
$start('alice', 'blackjack', 20);
$table = $show('alice');
check('page: a game on the table shows its moves and not the other games', [str_contains($table, 'value="hit"'), str_contains($table, 'value="stand"'), str_contains($table, 'name="stake"'),
    str_contains($table, 'Queen of clubs')], [true, true, false, false]);

finish();
