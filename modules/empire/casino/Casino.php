<?php

declare(strict_types=1);

namespace RealmForge\Modules\Casino;

use RealmForge\Core\GameError;
use RealmForge\Core\Module;
use RealmForge\Core\ModuleRoutes;
use RealmForge\Core\Play;
use RealmForge\Core\Web;

require_once __DIR__ . '/Rules.php';

/**
 * The casino: six games of chance that a player plays against the house, each with a bet in the resource the ruleset names.
 * What each game is lives in its own class (Blackjack.php and the others; see Rules::GAMES), with no database; this class does
 * everything that touches the game. Every move goes through the module host (module API 2), so the ruleset's `modules.casino`
 * entry sets the resource, the cap on a bet (`max_stake` and `max_stake_share` of what the player holds), the games a day
 * (`daily`, which counts every move, a hit or a roll too) and the cost in turns (`turns`) of starting a game; a ruleset with
 * no such entry gets no casino. A game costs its turns once, when it starts: the moves that follow cost none.
 *
 * Starting a game. The bet is checked against the cap and the balance by the host. A game that is over in one move (craps,
 * roulette, slots, or a blackjack on the deal) settles once, for what it returns less the bet. A game that goes on takes the
 * bet at once, so it cannot be spent meanwhile, and keeps its state (the cards or dice, anything the player must not see)
 * through the host. A player has one open game at a time, and starts another only when it is over.
 *
 * The next move. Whatever the player does goes to the game's rules, which refuse what does not fit. When the game ends, it
 * returns what it pays in one settlement and forgets its state.
 *
 * The module's own table, `mod_casino_games`, holds a line for each game: the bet, what is on the table, what came back. It is
 * what the page shows, so the page never reads what the player must not see.
 *
 * A refusal the module makes itself (a game that is closed, a move that does not fit) is a \DomainException or an
 * \InvalidArgumentException whose message is plain words; the host's own refusals (no round, not enough, a bet over the
 * cap, the day's games used up, ...) are a GameError.
 */
final class Casino extends Module
{
    /** How many finished games the page lists. */
    private const HISTORY = 10;

    /** The longest account of a game the table keeps. */
    private const SHOWN = 1000;

    /**
     * Filter for nav.links: a signed-in player sees the page in the menu.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function menuLink(array $links, array $context): array
    {
        if (($context['player'] ?? null) !== null) {
            $links[] = [$this->module->path(), 'Casino'];
        }
        return $links;
    }

    // ------------------------------------------------------------------ playing

    /**
     * Start a game for a player through the module host: the turn cost and the bet are checked and taken, the game is dealt,
     * spun or rolled, and a game that is over is settled, all in one transaction.
     * @param array<string,mixed> $given what the player chose besides the bet (for roulette, `type` and `pick`)
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     what the host answers; `result` holds `game`, `over`, `said` (what happened), `stake`, `back` (what the house paid, once the game is
     *     over) and `profit` (what the player gained, below 0 for a loss)
     * @throws \InvalidArgumentException when the game or the choice is not on offer
     * @throws \DomainException when the game is closed or the player has a game open
     * @throws GameError a refusal of the host (no_round, no_empire, module_off, daily_limit, stake_too_high, not_enough, ...)
     */
    public function start(int $userId, string $game, int $stake, array $given = []): array
    {
        $class = Rules::game($game) ?? throw new \InvalidArgumentException('Pick a game from the list.');
        if (!(bool)$this->module->setting($game)) {
            throw new \DomainException($class::title() . ' is closed right now.');
        }
        $bet = $class::bet($given);
        return $this->module->host()->play($userId, $game, fn(Play $play): array => $this->open($play, $userId, $game, $class, $bet),
            ['stake' => $stake]);
    }

    /**
     * Make the next move of the player's open game through the module host. It costs no turns of its own, and no bet.
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     the same as start()
     * @throws \DomainException when there is no open game, or the game has no such move now
     * @throws GameError a refusal of the host
     */
    public function move(int $userId, string $action): array
    {
        return $this->module->host()->play($userId, 'move', fn(Play $play): array => $this->next($play, $action), ['turns' => 0]);
    }

    /**
     * The move that starts a game: writes its line, plays the first move and takes or settles the bet.
     * @param class-string<Game> $class @param array<string,mixed> $bet
     * @return array<string,mixed>
     */
    private function open(Play $play, int $userId, string $game, string $class, array $bet): array
    {
        if (is_array($play->state()['open'] ?? null)) {
            throw new \DomainException('You still have a game on the table. Finish it before you start another.');
        }
        $db = $this->module->db;
        $roundId = (int)($this->module->game->rounds()->current()['round_id'] ?? throw new GameError('no_round'));
        $empire = (int)$db->fetchValue('SELECT empire_id FROM empires WHERE round_id = :r AND user_id = :u', ['r' => $roundId, 'u' => $userId]);
        $turn = $class::start(Rules::picker($play->random()), $bet);
        $db->execute('INSERT INTO ' . $this->module->table('games') . ' (round_id, empire_id, game, stake, started_at)
            VALUES (:r, :e, :g, :s, :t)', ['r' => $roundId, 'e' => $empire, 'g' => $game, 's' => $play->stake(), 't' => $this->module->clock->now()]);
        return $this->advance($play, $db->lastInsertId(), $game, $class, $play->stake(), $turn, false);
    }

    /**
     * The move that carries an open game on.
     * @return array<string,mixed>
     */
    private function next(Play $play, string $action): array
    {
        $open = $play->state()['open'] ?? null;
        if (!is_array($open)) {
            throw new \DomainException('You have no game on the table. Start one first.');
        }
        $class = Rules::game((string)$open['game']) ?? throw new \LogicException('The kept game ' . (string)$open['game'] . ' is not one the casino has.');
        $turn = $class::move($open['data'], $action, Rules::picker($play->random()));
        return $this->advance($play, (int)$open['row'], (string)$open['game'], $class, (int)$open['stake'], $turn, true);
    }

    /**
     * Put a turn into effect: a finished game settles what it returns and forgets its state; one that goes on takes its bet
     * (if it has not yet) and keeps its state and what is on the table.
     * @param class-string<Game> $class @param bool $taken whether the game's bet was taken by an earlier move
     * @param array{over:bool, back:int, data:array<string,mixed>, said:string} $turn
     * @return array<string,mixed>
     */
    private function advance(Play $play, int $row, string $game, string $class, int $stake, array $turn, bool $taken): array
    {
        $db = $this->module->db;
        $games = $this->module->table('games');
        $back = $turn['over'] ? Rules::back($stake, $turn['back']) : 0;
        if ($turn['over']) {
            $play->settle($taken ? $back : $back - $stake);
            $play->keep(['open' => null]);
            $db->execute("UPDATE $games SET back = :b, shown = :s, moves = '', finished_at = :t WHERE game_id = :g",
                ['b' => $back, 's' => mb_substr($turn['said'], 0, self::SHOWN), 't' => $this->module->clock->now(), 'g' => $row]);
        } else {
            if (!$taken) {
                $play->settle(-$stake);
            }
            $play->keep(['open' => ['game' => $game, 'row' => $row, 'stake' => $stake, 'data' => $turn['data']]]);
            $db->execute("UPDATE $games SET shown = :s, moves = :m WHERE game_id = :g", ['s' => mb_substr($class::table($turn['data']), 0, self::SHOWN),
                'm' => implode(',', $class::actions($turn['data'])), 'g' => $row]);
        }
        return ['game' => $game, 'over' => $turn['over'], 'said' => $turn['said'], 'stake' => $stake, 'back' => $back,
            'profit' => $turn['over'] ? $back - $stake : 0];
    }

    // ------------------------------------------------------------------ the page

    public function routes(ModuleRoutes $routes, Web $web): void
    {
        $routes->get('', fn(): string => $web->view->render('casino', $this->pageData($web->players->id())
            + ['lang' => $web->lang, 'csrf' => $web->csrf, 'flash' => $web->session->takeFlash()]));
        $routes->post('play', fn(): string => $this->act($web, false));
        $routes->post('move', fn(): string => $this->act($web, true));
    }

    /**
     * What the page shows a player (or a visitor, with no user id): what the player holds and the top bet, what a game
     * costs, the games on offer with their rules and bets, the game on the table, and the latest finished games.
     * @return array<string,mixed>
     */
    public function pageData(?int $userId): array
    {
        $db = $this->module->db;
        $round = $this->module->game->rounds()->current();
        $roundId = $round === null ? null : (int)$round['round_id'];
        $limits = $this->module->limits();
        $resource = $limits?->resource;
        $empire = $roundId === null || $userId === null ? null : $db->fetchValue(
            'SELECT empire_id FROM empires WHERE round_id = :r AND user_id = :u', ['r' => $roundId, 'u' => $userId]);
        $held = $empire === null || $resource === null ? 0 : (int)$db->fetchValue(
            'SELECT amount FROM empire_resources WHERE empire_id = :e AND item_key = :k', ['e' => $empire, 'k' => $resource]);
        $data = [
            'round' => $round, 'resource' => $resource, 'empire' => $empire !== null, 'held' => $held,
            'top' => $limits?->cap($held), 'cost' => $limits?->turns, 'games' => [], 'open' => null, 'recent' => [],
        ];
        foreach (Rules::GAMES as $key => $class) {
            $data['games'][] = ['key' => $key, 'title' => $class::title(), 'about' => $class::about(), 'bets' => $class::bets(),
                'on' => (bool)$this->module->setting($key)];
        }
        if ($empire === null) {
            return $data;
        }
        $games = $this->module->table('games');
        $open = $db->fetchOne("SELECT game, stake, shown, moves FROM $games WHERE empire_id = :e AND back IS NULL ORDER BY game_id DESC LIMIT 1", ['e' => $empire]);
        if ($open !== null) {
            $actions = array_filter(explode(',', (string)$open['moves']), static fn(string $a): bool => isset(Rules::ACTIONS[$a]));
            $data['open'] = ['key' => (string)$open['game'], 'title' => self::titleOf((string)$open['game']), 'stake' => (int)$open['stake'],
                'shown' => (string)$open['shown'], 'actions' => array_intersect_key(Rules::ACTIONS, array_flip($actions))];
        }
        $data['recent'] = array_map(static fn(array $g): array => ['title' => self::titleOf((string)$g['game']),
            'stake' => (int)$g['stake'], 'back' => (int)$g['back'], 'shown' => (string)$g['shown']],
            $db->fetchAll("SELECT game, stake, back, shown FROM $games WHERE empire_id = :e AND back IS NOT NULL ORDER BY game_id DESC LIMIT "
                . self::HISTORY, ['e' => $empire]));
        return $data;
    }

    /**
     * POST /m/casino/play and /m/casino/move: check the form, make the move, say how it went and go back to the page.
     */
    private function act(Web $web, bool $moving): string
    {
        $userId = $web->players->id();
        if ($userId === null) {
            return $this->go('/login');
        }
        if (!$web->csrf->validRequest()) {
            $web->session->flash($web->lang->t('error.form_expired'), 'error');
            return $this->go($this->module->path());
        }
        try {
            if ($moving) {
                $done = $this->move($userId, self::text($_POST['action'] ?? null));
            } else {
                $type = self::text($_POST['type'] ?? null);
                $stake = Rules::parseStake($_POST['stake'] ?? null) ?? throw new \InvalidArgumentException('Give your bet as a whole number of at least 1.');
                $done = $this->start($userId, self::text($_POST['game'] ?? null), $stake,
                    ['type' => $type, 'pick' => self::chosen($_POST['pick'] ?? null, $type)]);
            }
            $web->session->flash($this->said($web, $done));
        } catch (\InvalidArgumentException | \DomainException $e) {
            $web->session->flash($e->getMessage(), 'error');
        } catch (GameError $e) {
            $web->session->flash($web->lang->t('error.' . $e->key, $e->params), 'error');
        }
        return $this->go($this->module->path());
    }

    /**
     * What to tell a player after a move, in words: what happened, and what it means for their money once the game is over.
     * @param array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>} $done
     */
    private function said(Web $web, array $done): string
    {
        $r = $done['result'];
        if (!$r['over']) {
            return (string)$r['said'];
        }
        $money = fn(int $n): string => $web->lang->number($n) . ' ' . mb_strtolower($web->lang->name((string)$done['resource'], 'resource'));
        return $r['said'] . ' ' . match (true) {
            $r['profit'] > 0 => 'You win ' . $money($r['profit']) . '.',
            $r['profit'] === 0 => 'Your bet of ' . $money($r['stake']) . ' comes back.',
            default => 'You lose ' . $money(-$r['profit']) . '.',
        };
    }

    /** A game's name by its key. */
    private static function titleOf(string $key): string
    {
        $class = Rules::game($key);
        return $class === null ? $key : $class::title();
    }

    /** A form value as text: what a form field holds when it is a string, and nothing otherwise. */
    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /** The choice a form made for a kind of bet: the field named for it in the list of choices (`pick[<type>]`). */
    private static function chosen(mixed $picks, string $type): string
    {
        return is_array($picks) ? self::text($picks[$type] ?? null) : '';
    }

    private function go(string $to): string
    {
        if (!headers_sent()) {
            header('Location: ' . $to, true, 303);
        }
        return '';
    }
}
