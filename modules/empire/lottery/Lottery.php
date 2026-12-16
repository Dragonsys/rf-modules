<?php

declare(strict_types=1);

namespace RealmForge\Modules\Lottery;

use RealmForge\Core\EmpireChange;
use RealmForge\Core\GameError;
use RealmForge\Core\Module;
use RealmForge\Core\ModuleRoutes;
use RealmForge\Core\Play;
use RealmForge\Core\Random;
use RealmForge\Core\Web;
use RealmForge\Engine\Game;

require_once __DIR__ . '/Rules.php';

/**
 * The pick-five lottery. A player buys a ticket of five different numbers from 1 to 20 (or has them picked); each day,
 * when the game's daily run is done, five numbers are drawn and every waiting ticket is paid by how many it matched.
 * The game's rules for a pick, a prize and the jackpot are in Rules.php. A ticket is bought through the module host
 * (module API 2), so its price, the cap, the day's limit and the turn cost are the ruleset's `modules.lottery` entry;
 * prizes are paid through the host too. A ruleset with no such entry gets no lottery.
 */
final class Lottery extends Module
{
    /** The most winners a page lists for the last draw. */
    private const WINNERS_SHOWN = 20;

    /**
     * Filter for nav.links: a signed-in player sees the page in the menu.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function menuLink(array $links, array $context): array
    {
        if (($context['player'] ?? null) !== null) {
            $links[] = [$this->module->path(), 'Lottery'];
        }
        return $links;
    }

    // ------------------------------------------------------------------ the draw

    /**
     * Listener for round.daily: draw the day's numbers and pay the tickets waiting for them. A day is drawn once, and
     * nothing is drawn when no ticket waits.
     * @param array<string,mixed> $event
     */
    public function drawDay(array $event): void
    {
        $db = $this->module->db;
        $roundId = (int)$event['round_id'];
        $day = (int)$event['day'];
        $draws = $this->module->table('draws');
        if ($db->fetchValue("SELECT 1 FROM $draws WHERE round_id = :r AND day = :d", ['r' => $roundId, 'd' => $day]) !== null) {
            return;
        }
        $tickets = $db->fetchAll('SELECT ticket_id, empire_id, numbers, price FROM ' . $this->module->table('tickets')
            . ' WHERE round_id = :r AND draw_id IS NULL ORDER BY ticket_id', ['r' => $roundId]);
        if ($tickets === []) {
            return;
        }
        $drawn = Rules::random($this->dice());
        $pot = $this->claim($roundId, $day, $drawn, $tickets);
        if ($pot === null) {
            return;
        }
        $results = $this->score($tickets, $drawn, $pot['before']);
        $paid = $this->payAll($results, $drawn, $pot['resource']);
        $this->record($roundId, $pot['draw'], $results, $paid);
    }

    /**
     * Write the draw down and take the waiting tickets into it, in one step, so a day is drawn once and a ticket is
     * paid once. Null when the day was drawn meanwhile.
     * @param list<int> $drawn @param list<array<string,mixed>> $tickets
     * @return array{draw:int, before:int, resource:string}|null
     */
    private function claim(int $roundId, int $day, array $drawn, array $tickets): ?array
    {
        $db = $this->module->db;
        return $db->transaction(function () use ($db, $roundId, $day, $drawn, $tickets): ?array {
            $pot = $db->fetchOne('SELECT amount, resource FROM ' . $this->module->table('jackpots') . ' WHERE round_id = :r FOR UPDATE',
                ['r' => $roundId]);
            if ($pot === null) {
                return null;
            }
            $made = $db->execute('INSERT IGNORE INTO ' . $this->module->table('draws') . ' (round_id, day, numbers, tickets,
                    jackpot_before, jackpot_after, drawn_at) VALUES (:r, :d, :n, :t, :b, :a, :at)',
                ['r' => $roundId, 'd' => $day, 'n' => implode(',', $drawn), 't' => count($tickets), 'b' => $pot['amount'],
                    'a' => $pot['amount'], 'at' => $this->module->clock->now()]);
            if ($made === 0) {
                return null;
            }
            $draw = $db->lastInsertId();
            $ids = implode(',', array_map(static fn(array $t): int => (int)$t['ticket_id'], $tickets));
            $db->execute('UPDATE ' . $this->module->table('tickets') . " SET draw_id = :d WHERE draw_id IS NULL AND ticket_id IN ($ids)",
                ['d' => $draw]);
            return ['draw' => $draw, 'before' => (int)$pot['amount'], 'resource' => (string)$pot['resource']];
        });
    }

    /**
     * How many numbers each ticket matched and what it wins: the fixed prizes, and the jackpot split among the tickets
     * that matched all five.
     * @param list<array<string,mixed>> $tickets @param list<int> $drawn
     * @return list<array{id:int, empire:int, numbers:list<int>, matches:int, prize:int}>
     */
    private function score(array $tickets, array $drawn, int $jackpot): array
    {
        $results = [];
        foreach ($tickets as $t) {
            $numbers = array_map('intval', explode(',', (string)$t['numbers']));
            $matches = Rules::matches($numbers, $drawn);
            $results[] = ['id' => (int)$t['ticket_id'], 'empire' => (int)$t['empire_id'], 'numbers' => $numbers,
                'matches' => $matches, 'prize' => Rules::prize($matches, (int)$t['price'])];
        }
        $top = count(array_filter($results, static fn(array $r): bool => $r['matches'] === Rules::PICKS));
        [$each] = Rules::split($jackpot, $top);
        return array_map(static fn(array $r): array => $r['matches'] === Rules::PICKS ? ['prize' => $each] + $r : $r, $results);
    }

    /**
     * Pay each empire what its tickets won, and tell it how each ticket did. An empire that cannot be paid (it fell out
     * of the game, say) is skipped and the draw goes on.
     * @param list<array{id:int, empire:int, numbers:list<int>, matches:int, prize:int}> $results @param list<int> $drawn
     * @return array<int,int> what each ticket was paid, by ticket id
     */
    private function payAll(array $results, array $drawn, string $resource): array
    {
        $byEmpire = [];
        foreach ($results as $r) {
            $byEmpire[$r['empire']][] = $r;
        }
        $names = $this->module->db->fetchAll('SELECT empire_id, name FROM empires WHERE empire_id IN (' . implode(',', array_keys($byEmpire)) . ')');
        $names = array_column($names, 'name', 'empire_id');
        $paid = [];
        foreach ($byEmpire as $empireId => $tickets) {
            $paid += $this->pay($empireId, $tickets, $drawn, $resource, (string)($names[$empireId] ?? ''));
        }
        return $paid;
    }

    /**
     * One empire's prizes and notices, in the empire's own transaction.
     * @param list<array{id:int, empire:int, numbers:list<int>, matches:int, prize:int}> $tickets @param list<int> $drawn
     * @return array<int,int> what each ticket was paid, by ticket id
     */
    private function pay(int $empireId, array $tickets, array $drawn, string $resource, string $name): array
    {
        $paid = [];
        try {
            $this->module->host()->forEmpire($empireId, function (EmpireChange $change) use ($tickets, $drawn, $resource, $name, &$paid): void {
                foreach ($tickets as $t) {
                    $won = $t['prize'] > 0 && $change->add($resource, $t['prize']);
                    $paid[$t['id']] = $won ? $t['prize'] : 0;
                    $params = ['matches' => $t['matches'], 'numbers' => implode(', ', $drawn), 'ticket' => implode(', ', $t['numbers'])];
                    $change->notice($won ? 'won' : 'lost', $won ? $params + ['prize' => $t['prize'], 'resource' => $resource] : $params);
                    if ($won && $t['matches'] === Rules::PICKS) {
                        $change->notice('jackpot', ['empire' => $name, 'prize' => $t['prize'], 'resource' => $resource,
                            'numbers' => $params['numbers']], true);
                    }
                }
            });
        } catch (\Throwable $e) {
            error_log("RealmForge lottery: empire $empireId was not paid: " . $e->getMessage());
            return array_fill_keys(array_column($tickets, 'id'), 0);
        }
        return $paid;
    }

    /**
     * Save how the draw went: each ticket's matches and what it was paid, the jackpot (the paid jackpot comes out and
     * the seed goes in; the remainder of a split and any share that could not be paid stay), and the draw's totals.
     * @param list<array{id:int, empire:int, numbers:list<int>, matches:int, prize:int}> $results @param array<int,int> $paid
     */
    private function record(int $roundId, int $draw, array $results, array $paid): void
    {
        $db = $this->module->db;
        $tickets = $this->module->table('tickets');
        $jackpots = $this->module->table('jackpots');
        $won = 0;
        $jackpotPaid = 0;
        foreach ($results as $r) {
            $won += ($paid[$r['id']] ?? 0) > 0 ? 1 : 0;
            $jackpotPaid += $r['matches'] === Rules::PICKS ? ($paid[$r['id']] ?? 0) : 0;
        }
        $db->transaction(function () use ($db, $roundId, $draw, $results, $paid, $won, $jackpotPaid, $tickets, $jackpots): void {
            foreach ($results as $r) {
                $db->execute("UPDATE $tickets SET matches = :m, prize = :p WHERE ticket_id = :t",
                    ['m' => $r['matches'], 'p' => $paid[$r['id']] ?? 0, 't' => $r['id']]);
            }
            $db->execute("UPDATE $jackpots SET amount = amount - :paid + :seed WHERE round_id = :r",
                ['paid' => $jackpotPaid, 'seed' => $jackpotPaid > 0 ? (int)$this->module->setting('seed') : 0, 'r' => $roundId]);
            $db->execute('UPDATE ' . $this->module->table('draws') . " SET winners = :w, jackpot_after =
                (SELECT amount FROM $jackpots WHERE round_id = :r) WHERE draw_id = :d", ['w' => $won, 'r' => $roundId, 'd' => $draw]);
        });
    }

    // ------------------------------------------------------------------ dice

    /**
     * Where the draw's dice come from: the game's own, so a test can fix them, when the game is the empire engine; the
     * system's otherwise. Module API 2 gives a listener no dice of its own (a move gets them as Play::random()).
     * @return \Closure(int):int
     */
    private function dice(): \Closure
    {
        $game = $this->module->game;
        if ($game instanceof Game && property_exists($game->turns, 'random')) {
            return self::picker($game->turns->random);
        }
        return static fn(int $count): int => random_int(0, $count - 1);
    }

    /**
     * A position for Rules::random() from the game's dice.
     * @return \Closure(int):int
     */
    private static function picker(Random $random): \Closure
    {
        return static fn(int $count): int => max(0, min($count - 1, (int)floor($random->between(0, $count))));
    }

    // ------------------------------------------------------------------ buying and the page

    /**
     * Buy a ticket for a player through the module host: the price is taken, the ticket written and the jackpot grown in
     * one transaction. The ruleset's limits apply (its cap on a stake, the day's tickets, the turn cost).
     * @param ?array<array-key,mixed> $pick the player's five numbers (see Rules::parse()), or null for a quick pick
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     what the host answers; `result.numbers` is the ticket's numbers in order, like `3,7,12,15,20`
     * @throws \InvalidArgumentException when the pick is not five different numbers from 1 to 20 (nothing is taken)
     * @throws GameError a refusal of the host (no_round, no_empire, module_off, daily_limit, stake_too_high, not_enough, ...)
     */
    public function buyTicket(int $userId, ?array $pick): array
    {
        $numbers = null;
        if ($pick !== null) {
            [$numbers, $why] = Rules::parse($pick);
            if ($numbers === null) {
                throw new \InvalidArgumentException(Rules::reason((string)$why));
            }
        }
        return $this->module->host()->play($userId, 'ticket', fn(Play $play): array => $this->sell($play, $userId, $numbers),
            ['stake' => (int)$this->module->setting('price')]);
    }

    /**
     * The move: take the price, write the ticket and put the jackpot's share in, all in the move's transaction.
     * @param ?list<int> $numbers
     * @return array<string,mixed>
     */
    private function sell(Play $play, int $userId, ?array $numbers): array
    {
        $db = $this->module->db;
        $roundId = (int)($this->module->game->rounds()->current()['round_id'] ?? throw new GameError('no_round'));
        $numbers ??= Rules::random(self::picker($play->random()));
        $price = $play->stake();
        $play->settle(-$price);
        $empire = (int)$db->fetchValue('SELECT empire_id FROM empires WHERE round_id = :r AND user_id = :u', ['r' => $roundId, 'u' => $userId]);
        $db->execute('INSERT INTO ' . $this->module->table('tickets') . ' (round_id, empire_id, numbers, price, bought_at)
            VALUES (:r, :e, :n, :p, :t)',
            ['r' => $roundId, 'e' => $empire, 'n' => implode(',', $numbers), 'p' => $price, 't' => $this->module->clock->now()]);
        $grows = Rules::growth($price, (int)$this->module->setting('share'));
        $db->execute('INSERT INTO ' . $this->module->table('jackpots') . ' (round_id, amount, resource) VALUES (:r, :a, :res)
            ON DUPLICATE KEY UPDATE amount = amount + :grows',
            ['r' => $roundId, 'a' => (int)$this->module->setting('seed') + $grows, 'res' => $play->resource(), 'grows' => $grows]);
        return ['numbers' => implode(',', $numbers)];
    }

    public function routes(ModuleRoutes $routes, Web $web): void
    {
        $routes->get('', fn(): string => $web->view->render('lottery', $this->pageData($web->players->id())
            + ['lang' => $web->lang, 'csrf' => $web->csrf]));
        $routes->post('buy', fn(): string => $this->buy($web));
    }

    /**
     * What the page shows a player (or a visitor, with no user id): the jackpot and the price, whether the player may buy,
     * their tickets waiting for the next draw, and the last draw with its winners.
     * @return array<string,mixed>
     */
    public function pageData(?int $userId): array
    {
        $db = $this->module->db;
        $round = $this->module->game->rounds()->current();
        $roundId = $round === null ? null : (int)$round['round_id'];
        $empire = $roundId === null || $userId === null ? null : $db->fetchValue(
            'SELECT empire_id FROM empires WHERE round_id = :r AND user_id = :u', ['r' => $roundId, 'u' => $userId]);
        $pot = $roundId === null ? null : $db->fetchOne('SELECT amount, resource FROM ' . $this->module->table('jackpots') . ' WHERE round_id = :r',
            ['r' => $roundId]);
        $last = $roundId === null ? null : $db->fetchOne('SELECT * FROM ' . $this->module->table('draws')
            . ' WHERE round_id = :r ORDER BY day DESC LIMIT 1', ['r' => $roundId]);
        return [
            'round' => $round,
            'price' => (int)$this->module->setting('price'),
            'jackpot' => $pot === null ? (int)$this->module->setting('seed') : (int)$pot['amount'],
            'resource' => $pot === null ? null : (string)$pot['resource'],
            'canBuy' => $empire !== null,
            'waiting' => $empire === null ? [] : $db->fetchAll('SELECT numbers FROM ' . $this->module->table('tickets')
                . ' WHERE empire_id = :e AND draw_id IS NULL ORDER BY ticket_id', ['e' => $empire]),
            'last' => $last,
            'winners' => $last === null ? [] : $db->fetchAll('SELECT e.name, t.matches, t.prize FROM ' . $this->module->table('tickets')
                . ' t JOIN empires e ON e.empire_id = t.empire_id WHERE t.draw_id = :d AND t.prize > 0
                   ORDER BY t.prize DESC, t.ticket_id LIMIT ' . self::WINNERS_SHOWN, ['d' => $last['draw_id']]),
        ];
    }

    /** POST /m/lottery/buy: check the form and the pick, buy the ticket, say how it went and go back to the page. */
    private function buy(Web $web): string
    {
        $userId = $web->players->id();
        if ($userId === null) {
            return $this->go('/login');
        }
        if (!$web->csrf->validRequest()) {
            $web->session->flash($web->lang->t('error.form_expired'), 'error');
            return $this->go($this->module->path());
        }
        $given = $_POST['pick'] ?? [];
        try {
            $done = $this->buyTicket($userId, ($_POST['mode'] ?? '') === 'quick' ? null : (is_array($given) ? $given : []));
            $web->session->flash('Ticket bought for ' . $web->lang->number($done['stake']) . ' ' . $web->lang->name((string)$done['resource'], 'resource')
                . ': ' . str_replace(',', ', ', (string)$done['result']['numbers']) . '. It is in the next draw.');
        } catch (\InvalidArgumentException $e) {
            $web->session->flash($e->getMessage(), 'error');
        } catch (GameError $e) {
            $web->session->flash($web->lang->t('error.' . $e->key, $e->params), 'error');
        }
        return $this->go($this->module->path());
    }

    private function go(string $to): string
    {
        if (!headers_sent()) {
            header('Location: ' . $to, true, 303);
        }
        return '';
    }
}
