<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Cornerkings;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Engine\Computer\EmpireStrategy;
use RealmForge\Engine\Empire;
use RealmForge\Rulesets\RulesetInterface;

/**
 * How a computer vendor plays (RealmForge 0.6, docs/RULESETS.md#computer-players): the engine's own strategy for what is not
 * special to the street (it starts a vendor again after it goes broke), and this game's own actions played with a vendor's
 * judgment. Only the engine's computer players load this class; an older engine never asks for it.
 *
 * The engine shows a computer player what a person sees in GET /api/v1/me, which does not carry the vendor's own state (the
 * street of its stand, its style items, its cooks). The vendor therefore reads what it can see (cash, health permits, the
 * number of cooks, the daily profit, the minutes left and whether a rival's sabotage has cut its income) and, for the rest,
 * tries a move the game refuses for nothing when it does not fit: a refused move costs no minutes and nothing else. (The
 * context also carries the empire's own ruleset state in `extra`, which this class does not read yet.)
 *
 * What it plays, in this order (the minutes of the evening are what it has):
 * - A stand: the first on its first evening, a new one after sabotage, and a better street whenever the stand costs a
 *   twelfth of what the vendor is worth. Streets come in steps whose prices are more than 1.4 times apart, and a step is
 *   tried only while the vendor is worth well under the next one, so a vendor that cannot see its own street does not move down.
 * - Health permits for every cook it has and four to spare, bought together.
 * - Style items, as soon as they are affordable: they help hiring and poaching, and cash has no other use.
 * - Hiring, with most of the minutes left, and poaching a cook from a rival with the rest.
 * - Against rivals, as the personality likes: a pickpocket's try when the vendor has little cash to lose and the rival much, a
 *   tip to the police, sabotage of a rival close to its own standing, and a bribe to the inspector after a look at the rival.
 *
 * It never buys the diner, since that ends the round, and never lets a cook go: a cook costs nothing and earns overnight, so
 * only the diner has a use for that.
 */
final class CornerKingsStrategy implements ComputerStrategy
{
    /** What a stand may cost, as a share of what the vendor is worth. */
    private const STAND_SHARE = 0.12;

    /** A step of the stand's streets is tried only while the vendor is worth under this share of what the next step asks. */
    private const ZONE = 0.7;

    private EmpireStrategy $base;

    /** @var list<int> the streets a vendor steps through */
    private array $ladder = [];

    public function __construct(private RulesetInterface $ruleset)
    {
        $this->base = new EmpireStrategy($ruleset);
        if ($ruleset instanceof CornerKingsRuleset) {
            $last = (int)$ruleset->corner()['stand']['streets'];
            for ($n = 1; $n <= $last; $n = max($n + 1, (int)ceil($n * 1.35))) {
                $this->ladder[] = $n;
            }
        }
    }

    public function decide(ComputerContext $c): array
    {
        $e = $c->view['empire'] ?? null;
        $rules = $this->ruleset;
        if (!is_array($e) || ($e['status'] ?? Empire::ACTIVE) !== Empire::ACTIVE || !$c->has('act') || !$rules instanceof CornerKingsRuleset) {
            return $this->base->decide($c);
        }
        // the engine's strategy plays the game's actions blind: what it does apart from them is kept, they are not
        $moves = array_values(array_filter($this->base->decide($c), static fn (ComputerMove $m): bool => $m->action !== 'act'));
        $corner = $rules->corner();
        $cash = (int)($e['resources']['cash'] ?? 0);
        $permits = (int)($e['resources']['permits'] ?? 0);
        $cooks = (int)($e['ranking_columns']['cooks'] ?? 0);
        $worth = (int)($e['score'] ?? $cash);
        $left = min((int)($e['turns'] ?? 0), $c->turnBudget);
        $sabotaged = (float)($c->view['modifiers']['totals']['income'] ?? 1.0) < 0.999;
        $max = (int)$corner['cooks']['max'];
        $skill = EmpireStrategy::SKILL[$c->difficulty] ?? 0.8;
        $hostile = $this->weight($c->personality, 'attack') * $this->aggression($c->personality);
        $play = static function (string $action, array $params, string $note) use (&$moves, &$left, $c, $rules): bool {
            $minutes = (int)max($rules->rulesetActions()[$action]['turns']);
            $move = new ComputerMove('act', ['action' => $action] + $params, $note);
            if ($left < $minutes || $c->wasRefused($move)) {
                return false;
            }
            $moves[] = $move;
            $left -= $minutes;
            return true;
        };

        // a stand: the first one, a new one after sabotage, and a better street as the vendor grows
        $pristine = $cooks === 0 && $permits === 0;
        $street = $this->streetToTry($rules, $cash, $worth, $pristine, $sabotaged);
        if ($street > 0 && $play('stand', ['amount' => $street], 'a stand at ' . $rules->place($street))) {
            $cash -= $rules->standPrice($street);
        }
        // health permits for every cook, and a few to spare
        $price = (int)$corner['permits']['price'];
        if ($cooks >= 1 && $permits < $cooks + 1) {
            $count = min($max, $cooks + 4) - $permits;
            $count = min($count, intdiv(max(0, $cash), $price));
            if ($count > 0 && $play('permits', ['amount' => $count], "$count health permits")) {
                $cash -= $count * $price;
            }
        }
        // the next style item whenever it can be paid: the second is the cheapest it can be
        for ($i = 0; $i < 2 && $cash >= $rules->stylePrice(2); $i++) {
            if (!$play('style', [], 'the next style item')) {
                break;
            }
        }
        // hiring takes most of what the evening has left, poaching and the rivals the rest
        if ($cooks < $max) {
            for ($i = 0, $tries = (int)min(8, floor($left * 0.6 / 45)); $i < $tries; $i++) {
                $play('hire', [], 'hires a cook');
            }
        }
        if ($c->step >= 1) {
            $this->rivals($c, $e, $cash, $worth, !$pristine && $cooks < $max, $hostile, $skill, $play, $left);
        }
        return $moves;
    }

    // ------------------------------------------------------------------ the stand

    /** The street to try a stand at for a vendor worth this much, or 0 for none. */
    private function streetToTry(CornerKingsRuleset $rules, int $cash, int $worth, bool $pristine, bool $sabotaged): int
    {
        if ($pristine) {
            // the first evening: the dearest street that leaves some of the thousand for permits
            $best = 0;
            foreach ($this->ladder as $n) {
                $best = $rules->standPrice($n) <= $cash * 0.55 ? $n : $best;
            }
            return $best;
        }
        $k = null;
        foreach ($this->ladder as $i => $n) {
            if ($worth >= $rules->standPrice($n) / self::STAND_SHARE) {
                $k = $i;
            }
        }
        if ($k === null || ($k === 0 && !$sabotaged)) {
            return 0;
        }
        $next = $this->ladder[$k + 1] ?? null;
        // near the next step the vendor may stand there already, and cannot see it
        if (!$sabotaged && $next !== null && $worth >= self::ZONE * $rules->standPrice($next) / self::STAND_SHARE) {
            return 0;
        }
        for ($i = $k; $i >= 0; $i--) {
            if ($rules->standPrice($this->ladder[$i]) <= $cash * 0.9) {
                return $this->ladder[$i];
            }
        }
        return 0;
    }

    // ------------------------------------------------------------------ rivals

    /**
     * @param array<string,mixed> $e
     * @param callable(string, array<string,mixed>, string):bool $play
     */
    private function rivals(ComputerContext $c, array $e, int $cash, int $worth, bool $room, float $hostile, float $skill, callable $play, int $left): void
    {
        $targets = array_values(array_filter($c->targets(), static fn (array $t): bool => !($t['protected'] ?? false)
            && !($t['friend'] ?? false) && ($t['reach'] ?? true) !== false && (int)($t['score'] ?? 0) > 0));
        if ($targets === [] || $left < 5) {
            return;
        }
        usort($targets, static fn (array $a, array $b): int => (int)$b['score'] <=> (int)$a['score']);
        // poaching is hiring away from a rival: every vendor does it, with a stand and room for another cook
        if ($room && $c->step <= 3) {
            $pool = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['score'] * 3 >= $worth));
            if ($pool !== []) {
                $t = $this->pick($c, $pool, $skill);
                $play('poach', ['target' => (int)$t['empire_id']], 'poaches a cook from ' . ($t['name'] ?? ''));
            }
        }
        // a vendor of a quiet personality leaves the rest alone, and the rest comes once in a session
        if ($hostile <= 0 || $c->step !== 1 || $c->random->between(0, 1) >= min(0.9, 0.15 * $hostile + 0.1)) {
            return;
        }
        $rich = $targets[0];
        $est = 0.35 * (int)$rich['score'];   // what its cash may be: the score is cash and what the cooks ask
        $options = [];
        // a pickpocket is caught one time in ten and loses all it has: worth it only for a vendor with little to lose
        $options['theft'] = ['value' => 0.04 * $est - 0.1 * $cash, 'target' => $rich];
        $close = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['score'] * 10 >= $worth * 7));
        if ($close !== []) {
            $options['police'] = ['value' => 0.0176 * 0.35 * (int)$close[0]['score'], 'target' => $close[0]];
            // a backfire costs a style item: only a vendor that can buy it back, or one that is bold, takes the risk
            if ($cash >= 40000 || $hostile >= 4) {
                $options['sabotage'] = ['value' => 0.06 * (int)$close[0]['score'] - 0.01 * $worth, 'target' => $close[0]];
            }
        }
        // the inspector's bribe is a blind try at a cook's number: for a vendor with cash to spare
        if ($cash >= 20000) {
            $options['bribe'] = ['value' => 0.002 * (int)$rich['score'], 'target' => $rich];
        }
        $options = array_filter($options, static fn (array $o): bool => $o['value'] > 0);
        if ($options === []) {
            return;
        }
        uasort($options, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);
        $keys = array_keys($options);
        $action = (string)($c->random->between(0, 1) < $skill ? $keys[0] : $keys[(int)floor($c->random->between(0, count($keys) - 0.001))]);
        $target = (int)$options[$action]['target']['empire_id'];
        $name = (string)($options[$action]['target']['name'] ?? '');
        if ($action === 'bribe') {
            $play('lookup', ['target' => $target], "looks $name up");
            $number = (int)floor($c->random->between(3, 12.999));
            $play('bribe', ['target' => $target, 'item' => "cook_$number"], "bribes the inspector against a cook of $name");
            return;
        }
        $play($action, ['target' => $target], "$action on $name");
    }

    /**
     * One of the rivals, the first as often as the difficulty plays well, any of them otherwise.
     * @param list<array<string,mixed>> $pool
     * @return array<string,mixed>
     */
    private function pick(ComputerContext $c, array $pool, float $skill): array
    {
        return $pool[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($pool) - 0.001))];
    }

    private function weight(string $personality, string $activity): float
    {
        $tuning = $this->ruleset->computer()['personalities'][$personality]['priorities'] ?? [];
        return (float)($tuning[$activity] ?? EmpireStrategy::WEIGHTS[$personality][$activity] ?? EmpireStrategy::WEIGHTS['builder'][$activity]);
    }

    private function aggression(string $personality): float
    {
        $computer = $this->ruleset->computer();
        return max(0.0, (float)($computer['personalities'][$personality]['aggression'] ?? $computer['aggression']));
    }
}
