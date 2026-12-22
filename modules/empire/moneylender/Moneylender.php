<?php

declare(strict_types=1);

namespace RealmForge\Modules\Moneylender;

use RealmForge\Core\EmpireChange;
use RealmForge\Core\GameError;
use RealmForge\Core\Module;
use RealmForge\Core\ModuleRoutes;
use RealmForge\Core\Play;
use RealmForge\Core\Web;

require_once __DIR__ . '/Rules.php';

/**
 * The moneylender: loans against what an empire is worth, and a vault the empire's enemies cannot reach.
 *
 * Loans. An empire may owe up to a share of its worth (Rules::worth(), Rules::creditLimit()), and never more than the
 * ruleset's `max_stake` for the module. It has one loan account: borrowing adds to it, interest is added to it at every
 * daily run, and any part may be repaid at any time. The loan falls due `term` days after the empire started owing. At the
 * daily run after that, the lender collects: it takes what it can from the empire's resource, then from its vault, down to
 * nothing. What is still owed stays as debt (and keeps collecting interest and being collected at each daily run), and the
 * empire cannot borrow again until `ban_days` after the latest collection.
 *
 * The vault. Money put in leaves the empire (it is taken through the host), less a fee, and lives in the module's own
 * table, so an attack or an op on the empire cannot touch it. It holds at most `vault_cap`. Taking money out is free and
 * always allowed.
 *
 * Everything that changes an empire goes through the module host (module API 2): a loan pays the empire with
 * Play::settle(), a repayment or a deposit takes with it, and the daily run changes each empire with forEmpire(). The
 * ruleset's `modules.moneylender` entry names the resource and its `allow` must list it and `notice`. The module's own
 * tables are changed in the same transaction as the empire, so the two are saved or rolled back together.
 *
 * A refusal the module makes itself (loans switched off, over the limit, ...) is a \DomainException whose message is
 * plain words; the host's own refusals (no round, not enough, the day's moves used up, ...) are a GameError.
 */
final class Moneylender extends Module
{
    /** How many ledger lines the page shows. */
    private const HISTORY = 12;

    /**
     * Filter for nav.links: a signed-in player sees the page in the menu.
     * @param list<array{0:string,1:string}> $links @param array<string,mixed> $context
     * @return list<array{0:string,1:string}>
     */
    public function menuLink(array $links, array $context): array
    {
        if (($context['player'] ?? null) !== null) {
            $links[] = [$this->module->path(), 'Moneylender'];
        }
        return $links;
    }

    // ------------------------------------------------------------------ the daily run

    /**
     * Listener for round.daily: add the day's interest to every loan and collect the loans that are due. Each empire
     * with a loan is changed in a transaction of its own, so one that cannot be (it fell out of the game, say) is skipped
     * and the run goes on. A day's interest is added once to a loan, however often the daily run fires.
     * @param array<string,mixed> $event
     */
    public function dailyRun(array $event): void
    {
        $limits = $this->module->limits();
        if ($limits === null || $limits->resource === null) {
            return;
        }
        $db = $this->module->db;
        $roundId = (int)$event['round_id'];
        $day = (int)$event['day'];
        $db->execute('INSERT INTO ' . $this->module->table('days') . ' (round_id, last_day) VALUES (:r, :d)
            ON DUPLICATE KEY UPDATE last_day = GREATEST(last_day, :d2)', ['r' => $roundId, 'd' => $day, 'd2' => $day]);
        $resource = $limits->resource;
        $playing = array_map('intval', (array)($event['empires'] ?? []));
        $owing = $db->fetchAll('SELECT empire_id FROM ' . $this->module->table('accounts')
            . ' WHERE round_id = :r AND owed > 0 AND interest_day < :d ORDER BY empire_id', ['r' => $roundId, 'd' => $day]);
        foreach ($owing as $row) {
            $empireId = (int)$row['empire_id'];
            if (!in_array($empireId, $playing, true)) {
                continue;
            }
            try {
                $this->module->host()->forEmpire($empireId, fn(EmpireChange $change) => $this->settleDay($change, $roundId, $day, $resource));
            } catch (\Throwable $e) {
                error_log("RealmForge moneylender: empire $empireId was not settled for day $day: " . $e->getMessage());
            }
        }
    }

    /**
     * One empire's day, in its transaction: the interest, then the collection when the loan is due.
     */
    private function settleDay(EmpireChange $change, int $roundId, int $day, string $resource): void
    {
        $db = $this->module->db;
        $accounts = $this->module->table('accounts');
        $empireId = $change->empireId();
        $acct = $db->fetchOne("SELECT * FROM $accounts WHERE empire_id = :e FOR UPDATE", ['e' => $empireId]);
        if ($acct === null || (int)$acct['owed'] < 1 || (int)$acct['interest_day'] >= $day) {
            return;
        }
        $now = $this->module->clock->now();
        $owed = (int)$acct['owed'];
        $vault = (int)$acct['vault'];
        $banned = (int)$acct['banned_until'];
        $dueAt = $acct['due_at'] === null ? null : (int)$acct['due_at'];

        $interest = Rules::charge($owed, (int)$this->module->setting('interest'));
        $owed += $interest;
        if ($interest > 0) {
            $this->note($roundId, $empireId, 'interest', $interest, 0, $owed, $vault);
            $change->notice('interest', ['amount' => $interest, 'owed' => $owed, 'resource' => $resource]);
        }

        if ($dueAt !== null && $dueAt <= $now) {
            $limits = $this->module->limits();
            $held = $limits !== null && $limits->allows($resource) ? $change->balance($resource) : 0;
            [$fromEmpire, $fromVault, $left] = Rules::collect($owed, $held, $vault);
            if ($fromEmpire > 0) {
                $change->take($resource, $fromEmpire);
            }
            $owed = $left;
            $vault -= $fromVault;
            $days = (int)$this->module->setting('ban_days');
            $banned = $days > 0 ? $now + $days * Rules::DAY : $banned;
            $this->note($roundId, $empireId, 'collection', $fromEmpire + $fromVault, 0, $owed, $vault);
            $change->notice('collected', ['taken' => $fromEmpire, 'vault' => $fromVault, 'left' => $left, 'ban' => $days,
                'resource' => $resource]);
            $dueAt = $owed > 0 ? $dueAt : null;
        }

        $db->execute("UPDATE $accounts SET owed = :o, vault = :v, due_at = :due, banned_until = :b, interest_day = :d WHERE empire_id = :e",
            ['o' => $owed, 'v' => $vault, 'due' => $dueAt, 'b' => $banned, 'd' => $day, 'e' => $empireId]);
    }

    // ------------------------------------------------------------------ what a player does

    /**
     * Borrow an amount of the ruleset's resource, up to the empire's limit. It is paid to the empire at once; the loan falls
     * due `term` days after the empire started owing.
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     what the host answers; `result` has `owed` (now) and `due_at`
     * @throws \DomainException when loans are off, the empire is banned or owes an overdue loan, or the amount is over the limit
     * @throws GameError a refusal of the host (no_round, no_empire, module_off, daily_limit, ...)
     */
    public function borrow(int $userId, int $amount): array
    {
        $this->needAmount($amount);
        return $this->module->host()->play($userId, 'borrow', fn(Play $play): array => $this->lend($play, $userId, $amount));
    }

    /**
     * Repay part of the loan, or with a null amount as much of it as the empire can pay now. Never more than is owed.
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     `result` has `paid` and `owed` (what is left)
     * @throws \DomainException when nothing is owed or the empire has nothing to pay with
     * @throws GameError not_enough when the empire has less than the amount, and the host's refusals
     */
    public function repay(int $userId, ?int $amount): array
    {
        if ($amount !== null) {
            $this->needAmount($amount);
        }
        return $this->module->host()->play($userId, 'repay', fn(Play $play): array => $this->payBack($play, $userId, $amount));
    }

    /**
     * Put an amount in the vault. The fee comes off it, and what is left must fit in the vault's room.
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     `result` has `fee`, `put` (what went in) and `vault` (what it holds now)
     * @throws \DomainException when the vault is off, the amount is too small to pay its fee, or it does not fit
     * @throws GameError not_enough when the empire has less than the amount, and the host's refusals
     */
    public function deposit(int $userId, int $amount): array
    {
        $this->needAmount($amount);
        return $this->module->host()->play($userId, 'deposit', fn(Play $play): array => $this->store($play, $userId, $amount));
    }

    /**
     * Take an amount out of the vault, or with a null amount everything in it. It is free, and allowed with the vault off.
     * @return array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>}
     *     `result` has `taken` and `vault` (what is left)
     * @throws \DomainException when the vault holds less than the amount
     * @throws GameError the host's refusals
     */
    public function withdraw(int $userId, ?int $amount): array
    {
        if ($amount !== null) {
            $this->needAmount($amount);
        }
        return $this->module->host()->play($userId, 'withdraw', fn(Play $play): array => $this->retrieve($play, $userId, $amount));
    }

    private function needAmount(int $amount): void
    {
        if ($amount < 1 || $amount > Rules::LARGEST) {
            throw new \DomainException('Give a whole number of at least 1.');
        }
    }

    /**
     * The loan: check the lender will deal, take the amount into the account and pay the empire.
     * @return array<string,mixed>
     */
    private function lend(Play $play, int $userId, int $amount): array
    {
        if (!(bool)$this->module->setting('loans')) {
            throw new \DomainException('The moneylender is not making loans right now.');
        }
        [$roundId, $empireId] = $this->seat($userId);
        $acct = $this->account($roundId, $empireId);
        $now = $this->module->clock->now();
        $owed = (int)$acct['owed'];
        if ($owed > 0 && $acct['due_at'] !== null && (int)$acct['due_at'] <= $now) {
            throw new \DomainException('Your loan is overdue. Repay it before you borrow again.');
        }
        if ((int)$acct['banned_until'] > $now) {
            throw new \DomainException('The moneylender will not lend to you until ' . self::when((int)$acct['banned_until']) . '.');
        }
        $room = max(0, $this->limit($empireId) - $owed);
        if ($amount > $room) {
            throw new \DomainException($room === 0 ? 'You already owe as much as the moneylender allows.'
                : 'You may borrow at most ' . number_format($room) . ' more.');
        }
        $term = (int)$this->module->setting('term');
        $dueAt = $owed > 0 ? (int)$acct['due_at'] : $now + $term * Rules::DAY;
        $total = $owed + $amount;
        $play->settle($amount, ['event' => 'borrowed', 'params' => ['amount' => $amount, 'owed' => $total, 'days' => $term]]);
        $this->module->db->execute('UPDATE ' . $this->module->table('accounts') . ' SET owed = :o, due_at = :due, interest_day = :d
            WHERE empire_id = :e', ['o' => $total, 'due' => $dueAt, 'd' => $owed > 0 ? (int)$acct['interest_day'] : $this->lastDay($roundId),
            'e' => $empireId]);
        $this->note($roundId, $empireId, 'loan', $amount, 0, $total, (int)$acct['vault']);
        return ['owed' => $total, 'due_at' => $dueAt];
    }

    /**
     * A repayment: take it from the empire and from the account. Paying all that is owed clears the due date.
     * @return array<string,mixed>
     */
    private function payBack(Play $play, int $userId, ?int $amount): array
    {
        [$roundId, $empireId] = $this->seat($userId);
        $acct = $this->account($roundId, $empireId);
        $owed = (int)$acct['owed'];
        if ($owed < 1) {
            throw new \DomainException('You owe the moneylender nothing.');
        }
        $paid = min($owed, $amount ?? $play->balance());
        if ($paid < 1) {
            throw new \DomainException('You have nothing to pay with.');
        }
        $left = $owed - $paid;
        $play->settle(-$paid, ['event' => 'repaid', 'params' => ['amount' => $paid, 'owed' => $left]]);
        $this->module->db->execute('UPDATE ' . $this->module->table('accounts') . ' SET owed = :o, due_at = :due WHERE empire_id = :e',
            ['o' => $left, 'due' => $left > 0 ? $acct['due_at'] : null, 'e' => $empireId]);
        $this->note($roundId, $empireId, 'repayment', $paid, 0, $left, (int)$acct['vault']);
        return ['paid' => $paid, 'owed' => $left];
    }

    /**
     * A deposit: take the amount from the empire, and put it less the fee in the vault.
     * @return array<string,mixed>
     */
    private function store(Play $play, int $userId, int $amount): array
    {
        if (!(bool)$this->module->setting('vault')) {
            throw new \DomainException('The vault is closed right now.');
        }
        [$roundId, $empireId] = $this->seat($userId);
        $acct = $this->account($roundId, $empireId);
        $held = (int)$acct['vault'];
        $feeBasis = (int)$this->module->setting('vault_fee');
        [$fee, $put] = Rules::deposit($amount, $feeBasis);
        if ($put < 1) {
            throw new \DomainException('That is too little to put in the vault: the fee would take all of it.');
        }
        $room = max(0, (int)$this->module->setting('vault_cap') - $held);
        if ($put > $room) {
            throw new \DomainException($room === 0 ? 'The vault is full.'
                : 'The vault has room for ' . number_format($room) . ' more, so you may put in at most '
                . number_format(Rules::maxDeposit($room, $feeBasis, $amount)) . '.');
        }
        $play->settle(-$amount, ['event' => 'deposited', 'params' => ['amount' => $amount, 'fee' => $fee, 'vault' => $held + $put]]);
        $this->module->db->execute('UPDATE ' . $this->module->table('accounts') . ' SET vault = :v WHERE empire_id = :e',
            ['v' => $held + $put, 'e' => $empireId]);
        $this->note($roundId, $empireId, 'deposit', $amount, $fee, (int)$acct['owed'], $held + $put);
        return ['fee' => $fee, 'put' => $put, 'vault' => $held + $put];
    }

    /**
     * A withdrawal: pay the empire from the vault.
     * @return array<string,mixed>
     */
    private function retrieve(Play $play, int $userId, ?int $amount): array
    {
        [$roundId, $empireId] = $this->seat($userId);
        $acct = $this->account($roundId, $empireId);
        $held = (int)$acct['vault'];
        $taken = $amount ?? $held;
        if ($taken < 1) {
            throw new \DomainException('Your vault is empty.');
        }
        if ($taken > $held) {
            throw new \DomainException('Your vault holds only ' . number_format($held) . '.');
        }
        $play->settle($taken, ['event' => 'withdrawn', 'params' => ['amount' => $taken, 'vault' => $held - $taken]]);
        $this->module->db->execute('UPDATE ' . $this->module->table('accounts') . ' SET vault = :v WHERE empire_id = :e',
            ['v' => $held - $taken, 'e' => $empireId]);
        $this->note($roundId, $empireId, 'withdrawal', $taken, 0, (int)$acct['owed'], $held - $taken);
        return ['taken' => $taken, 'vault' => $held - $taken];
    }

    // ------------------------------------------------------------------ the account

    /**
     * The running round and the player's empire in it. The host has checked both exist before a move runs.
     * @return array{0:int, 1:int}
     */
    private function seat(int $userId): array
    {
        $roundId = (int)($this->module->game->rounds()->current()['round_id'] ?? throw new GameError('no_round'));
        $empireId = $this->module->db->fetchValue('SELECT empire_id FROM empires WHERE round_id = :r AND user_id = :u',
            ['r' => $roundId, 'u' => $userId]);
        return [$roundId, (int)($empireId ?? throw new GameError('no_empire'))];
    }

    /**
     * The empire's account, made if it has none, read with a lock. The empire's own row is locked for the whole move, so
     * nothing else changes the account meanwhile; the lock only keeps the read honest.
     * @return array<string,mixed>
     */
    private function account(int $roundId, int $empireId): array
    {
        $db = $this->module->db;
        $table = $this->module->table('accounts');
        $db->execute("INSERT IGNORE INTO $table (empire_id, round_id) VALUES (:e, :r)", ['e' => $empireId, 'r' => $roundId]);
        return $db->fetchOne("SELECT * FROM $table WHERE empire_id = :e FOR UPDATE", ['e' => $empireId])
            ?? throw new \LogicException('The moneylender account could not be made.');
    }

    /** The round day of the latest daily run the module saw (0 before any). */
    private function lastDay(int $roundId): int
    {
        return (int)$this->module->db->fetchValue('SELECT last_day FROM ' . $this->module->table('days') . ' WHERE round_id = :r',
            ['r' => $roundId]);
    }

    /** What the empire may owe in all: a share of its worth, capped by the ruleset's max_stake for the module. */
    private function limit(int $empireId): int
    {
        $row = $this->module->db->fetchOne('SELECT networth, score FROM empires WHERE empire_id = :e', ['e' => $empireId]);
        if ($row === null) {
            return 0;
        }
        return Rules::creditLimit(Rules::worth((int)$row['networth'], (int)$row['score']), (int)$this->module->setting('credit_share'),
            $this->module->limits()?->maxStake);
    }

    private function note(int $roundId, int $empireId, string $kind, int $amount, int $fee, int $owed, int $vault): void
    {
        $this->module->db->execute('INSERT INTO ' . $this->module->table('ledger') . ' (round_id, empire_id, kind, amount, fee, owed_after,
            vault_after, at) VALUES (:r, :e, :k, :a, :f, :o, :v, :t)', ['r' => $roundId, 'e' => $empireId, 'k' => $kind, 'a' => $amount,
            'f' => $fee, 'o' => $owed, 'v' => $vault, 't' => $this->module->clock->now()]);
    }

    private static function when(int $time): string
    {
        return gmdate('Y-m-d H:i', $time) . ' UTC';
    }

    // ------------------------------------------------------------------ the page

    public function routes(ModuleRoutes $routes, Web $web): void
    {
        $routes->get('', fn(): string => $web->view->render('moneylender', $this->pageData($web->players->id())
            + ['lang' => $web->lang, 'csrf' => $web->csrf, 'flash' => $web->session->takeFlash()]));
        foreach (['borrow', 'repay', 'deposit', 'withdraw'] as $what) {
            $routes->post($what, fn(): string => $this->act($web, $what));
        }
    }

    /**
     * What the page shows a player (or a visitor, with no user id): the empire's worth and credit limit, what it owes and
     * when that falls due, whether it may borrow, its vault, the settings that matter to it and its latest ledger lines.
     * @return array<string,mixed>
     */
    public function pageData(?int $userId): array
    {
        $db = $this->module->db;
        $round = $this->module->game->rounds()->current();
        $roundId = $round === null ? null : (int)$round['round_id'];
        $limits = $this->module->limits();
        $resource = $limits?->resource;
        $empire = $roundId === null || $userId === null ? null : $db->fetchOne(
            'SELECT empire_id, networth, score FROM empires WHERE round_id = :r AND user_id = :u', ['r' => $roundId, 'u' => $userId]);
        $data = [
            'round' => $round,
            'resource' => $resource,
            'empire' => $empire !== null,
            'loans' => (bool)$this->module->setting('loans'),
            'vaultOpen' => (bool)$this->module->setting('vault'),
            'interest' => (int)$this->module->setting('interest'),
            'term' => (int)$this->module->setting('term'),
            'banDays' => (int)$this->module->setting('ban_days'),
            'creditShare' => (int)$this->module->setting('credit_share'),
            'feeBasis' => (int)$this->module->setting('vault_fee'),
            'vaultCap' => (int)$this->module->setting('vault_cap'),
            'now' => $this->module->clock->now(),
            'worth' => 0, 'limit' => 0, 'room' => 0, 'owed' => 0, 'dueAt' => null, 'bannedUntil' => 0, 'vault' => 0, 'held' => 0,
            'history' => [],
        ];
        if ($empire === null || $resource === null) {
            return $data;
        }
        $empireId = (int)$empire['empire_id'];
        $acct = $db->fetchOne('SELECT * FROM ' . $this->module->table('accounts') . ' WHERE empire_id = :e', ['e' => $empireId]);
        $owed = (int)($acct['owed'] ?? 0);
        $limit = Rules::creditLimit(Rules::worth((int)$empire['networth'], (int)$empire['score']), $data['creditShare'], $limits?->maxStake);
        return [
            'worth' => Rules::worth((int)$empire['networth'], (int)$empire['score']),
            'limit' => $limit,
            'room' => max(0, $limit - $owed),
            'owed' => $owed,
            'dueAt' => $owed > 0 && ($acct['due_at'] ?? null) !== null ? (int)$acct['due_at'] : null,
            'bannedUntil' => (int)($acct['banned_until'] ?? 0),
            'vault' => (int)($acct['vault'] ?? 0),
            'held' => (int)$db->fetchValue('SELECT amount FROM empire_resources WHERE empire_id = :e AND item_key = :k',
                ['e' => $empireId, 'k' => $resource]),
            'history' => $db->fetchAll('SELECT kind, amount, fee, owed_after, vault_after, at FROM ' . $this->module->table('ledger')
                . ' WHERE empire_id = :e ORDER BY ledger_id DESC LIMIT ' . self::HISTORY, ['e' => $empireId]),
        ] + $data;
    }

    /** POST /m/moneylender/<what>: check the form, do it, say how it went and go back to the page. */
    private function act(Web $web, string $what): string
    {
        $userId = $web->players->id();
        if ($userId === null) {
            return $this->go('/login');
        }
        if (!$web->csrf->validRequest()) {
            $web->session->flash($web->lang->t('error.form_expired'), 'error');
            return $this->go($this->module->path());
        }
        $amount = Rules::parseAmount($_POST['amount'] ?? null);
        $all = ($_POST['mode'] ?? '') === 'all' && ($what === 'repay' || $what === 'withdraw');
        try {
            if ($amount === null && !$all) {
                throw new \DomainException('Give a whole number of at least 1.');
            }
            $done = match ($what) {
                'borrow' => $this->borrow($userId, (int)$amount),
                'repay' => $this->repay($userId, $all ? null : $amount),
                'deposit' => $this->deposit($userId, (int)$amount),
                default => $this->withdraw($userId, $all ? null : $amount),
            };
            $web->session->flash($this->said($web, $what, $done));
        } catch (\DomainException $e) {
            $web->session->flash($e->getMessage(), 'error');
        } catch (GameError $e) {
            $web->session->flash($web->lang->t('error.' . $e->key, $e->params), 'error');
        }
        return $this->go($this->module->path());
    }

    /**
     * What to tell a player after a move, in words.
     * @param array{kind:string, stake:int, resource:?string, net:int, balance:?int, turns:int, result:array<string,mixed>} $done
     */
    private function said(Web $web, string $what, array $done): string
    {
        $n = static fn(int $x): string => $web->lang->number($x) . ' ' . $web->lang->name((string)$done['resource'], 'resource');
        $r = $done['result'];
        return match ($what) {
            'borrow' => 'You borrowed ' . $n(abs($done['net'])) . '. You owe ' . $n((int)$r['owed']) . ', due ' . self::when((int)$r['due_at']) . '.',
            'repay' => 'You repaid ' . $n((int)$r['paid']) . '. ' . ((int)$r['owed'] > 0 ? 'You still owe ' . $n((int)$r['owed']) . '.' : 'The loan is cleared.'),
            'deposit' => 'You paid ' . $n(abs($done['net'])) . ' into the vault, less a fee of ' . $n((int)$r['fee']) . '. It holds ' . $n((int)$r['vault']) . '.',
            default => 'You took ' . $n((int)$r['taken']) . ' out of the vault. It holds ' . $n((int)$r['vault']) . '.',
        };
    }

    private function go(string $to): string
    {
        if (!headers_sent()) {
            header('Location: ' . $to, true, 303);
        }
        return '';
    }
}
