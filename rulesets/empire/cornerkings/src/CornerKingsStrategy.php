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
 * A vendor reads its own books: the context's `extra` is the state of its own cart (the street of its stand, its style
 * items, its cooks and the hires it has made today), and the view carries its cash, its permits, its worth and the minutes
 * it has left. It asks the game only for what it can pay and what the game allows, so a move is not refused for a stand it
 * cannot afford, a style item it already owns or a hire it may not make. A rival is read from the rankings: its worth and its
 * number of cooks (a rival's cash is what its worth leaves after its cooks, which reads a little high for a vendor that has built
 * much, since its stand and style count in its worth too), which is all a vendor can see of another cart.
 *
 * What it plays, in this order (the minutes of the evening are what it has):
 * - A stand: the dearest street it can pay for on its first evening (leaving the price of a few permits), a new one after
 *   sabotage (where it stood, or better, within a twelfth of what it is worth), and a better street when moving there costs
 *   under a twelfth of what it is worth (less what its old stand sells back for) and raises a cook's chance of joining enough
 *   to be worth the minutes. A vendor with all the cooks it may have has no use for a better street.
 * - Health permits for every cook it has and as many to spare as it may still hire today, bought together.
 * - Style items, one at a time and only when it can pay the next one, and never once it owns them all.
 * - Hiring, only with a stand and hires left for the day, as many tries as the cook's chance asks for to fill them (a refused
 *   hire is a try the cook turned down, and costs minutes). Poaching a cook from a rival that has some is hiring too, in the same
 *   step and at every step up to the fourth, one at a time, and the hires of the day do not limit it, only the room for a cook:
 *   it comes before the hires when its chance against an equal rival (what a vendor can see of one) is at least that of a
 *   hire, and after them otherwise, with its minutes kept from the hires.
 * - Against rivals (from the second step), as the personality likes: a pickpocket's try when the vendor has little cash to lose and the rival much, a
 *   tip to the police, sabotage of a rival close to its own standing, and a bribe to the inspector after a look at the rival,
 *   against the last of its cooks (the one a rival that kept few permits has left uncovered; what the look shows is for the
 *   vendor's owner, the strategy cannot read it).
 *
 * It never buys the diner, since that ends the round, and never lets a cook go: a cook costs nothing and earns overnight, so
 * only the diner has a use for that.
 */
final class CornerKingsStrategy implements ComputerStrategy
{
    /** What a stand may cost, as a share of what the vendor is worth. */
    private const STAND_SHARE = 0.12;

    /** A better street is worth the minutes of moving when the hires it saves repay them in this many evenings. */
    private const PAYBACK_EVENINGS = 3;

    /** Minutes a hire takes, at most (the game's own figure is between 40 and 50). */
    private const HIRE_MINUTES = 45;

    private EmpireStrategy $base;

    public function __construct(private RulesetInterface $ruleset)
    {
        $this->base = new EmpireStrategy($ruleset);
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
        $extra = property_exists($c, 'extra') ? $c->extra : [];
        $cash = (int)($e['resources']['cash'] ?? 0);
        $permits = (int)($e['resources']['permits'] ?? 0);
        $cooks = is_array($extra['cooks'] ?? null) ? count($extra['cooks']) : (int)($e['ranking_columns']['cooks'] ?? 0);
        $street = (int)($extra['street'] ?? 0);
        $style = max(1, (int)($extra['style'] ?? $corner['style']['start']));
        $worth = (int)($e['score'] ?? $cash);
        $left = min((int)($e['turns'] ?? 0), $c->turnBudget);
        $max = (int)$corner['cooks']['max'];
        $hiresLeft = max(0, min((int)$corner['cooks']['hires_a_day'] - (int)($extra['hires'] ?? 0), $max - $cooks));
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

        // permits for every cook, and as many to spare as it may hire today: the stand leaves the price of these
        $price = (int)$corner['permits']['price'];
        $want = min($max, $cooks + max(1, $hiresLeft));
        $reserve = $price * max(0, $want - $permits);
        // a stand: the first one, a new one after sabotage, and a better street as the vendor grows
        $new = $this->streetToSet($rules, $street, $style, $cooks, (int)($extra['at'] ?? 1), $cash - $reserve, $worth);
        if ($new > 0 && $play('stand', ['amount' => $new], 'a stand at ' . $rules->place($new))) {
            $cash -= $rules->standPrice($new) - $rules->standRefund($street);
            $street = $new;
        }
        if ($cooks >= 1 && $permits < $cooks + 1) {
            $count = min($want - $permits, intdiv(max(0, $cash), $price));
            if ($count > 0 && $play('permits', ['amount' => $count], "$count health permits")) {
                $cash -= $count * $price;
            }
        }
        // the next style item whenever it can be paid, once there is a stand for the cooks to join
        for ($i = 0; $i < 2 && $street > 0 && $style < count($rules->styleItems()) && $cash >= $rules->stylePrice($style + 1); $i++) {
            if (!$play('style', [], 'the next style item')) {
                break;
            }
            $cash -= $rules->stylePrice($style + 1);
            $style++;
        }
        // hiring takes most of what the evening has left, and so does poaching, which is hiring from a rival: with a stand and room
        // for a cook it is played in the same step, first when its chance is as good as a hire's, else after the hires with its
        // minutes kept from them
        $join = max(0.05, $rules->joinChance($style, $street));
        $poach = null;
        if ($street > 0 && $cooks < $max && $c->step <= 3) {
            $poachable = $this->poachable($c);
            $poach = $poachable === [] ? null : $this->pick($c, $poachable, $skill);
        }
        $first = $poach !== null && $rules->poachChance($style, $street, $style, $street) >= $join;
        $poached = false;
        if ($first) {
            $poached = $play('poach', ['target' => (int)$poach['empire_id']], 'poaches a cook from ' . ($poach['name'] ?? ''));
            $poach = null;
        }
        if ($street > 0 && $hiresLeft > 0) {
            $hiresLeft = $poached ? min($hiresLeft, $max - $cooks - 1) : $hiresLeft;
            $kept = $poach === null ? 0 : (int)max($rules->rulesetActions()['poach']['turns']);
            $tries = (int)min(8, floor(max(0, $left - $kept) * 0.6 / self::HIRE_MINUTES), max(1, floor($hiresLeft / $join)));
            for ($i = 0; $i < $tries; $i++) {
                $play('hire', [], 'hires a cook');
            }
        }
        if ($poach !== null) {
            $play('poach', ['target' => (int)$poach['empire_id']], 'poaches a cook from ' . ($poach['name'] ?? ''));
        }
        if ($c->step >= 1) {
            $this->rivals($c, $rules, ['cash' => $cash, 'worth' => $worth, 'left' => $left], $hostile, $skill, $play);
        }
        return $moves;
    }

    // ------------------------------------------------------------------ the stand

    /**
     * The street to set a stand up at, or 0 for none. $room is the cash it may spend after the permits. With no stand the
     * vendor sets one up at once: on its first evening, with no cooks, at the dearest street it can pay; after sabotage where
     * it stood or at what a twelfth of its worth buys, as far as the cash goes. With a stand it moves only up, to the best
     * street whose price (less what the old stand sells back for) is under a twelfth of its worth, and only when the cooks it
     * then wins in fewer tries save the minutes of moving within a few evenings; a vendor with all its cooks is content.
     */
    private function streetToSet(CornerKingsRuleset $rules, int $street, int $style, int $cooks, int $at, int $room, int $worth): int
    {
        $corner = $rules->corner();
        if ($street > 0 && $cooks >= (int)$corner['cooks']['max']) {
            return 0;
        }
        $limit = (int)floor(self::STAND_SHARE * $worth);
        $limit = match (true) {
            $street > 0 => min($room, $limit),
            $cooks === 0 => $room,
            default => min($room, max($rules->standPrice($at), $limit)),
        };
        $back = $rules->standRefund($street);
        // the tries a hire takes are one over the chance of it: the evening's hires, each with the tries a better street saves
        $saves = static fn (int $n): float => (int)$corner['cooks']['hires_a_day'] * self::HIRE_MINUTES
            * (1 / $rules->joinChance($style, $street) - 1 / $rules->joinChance($style, $n));
        $moving = (int)max($rules->rulesetActions()['stand']['turns']);
        for ($n = (int)$corner['stand']['streets']; $n > $street; $n--) {
            if ($rules->standPrice($n) - $back <= $limit && ($street === 0 || $saves($n) * self::PAYBACK_EVENINGS >= $moving)) {
                return $n;
            }
        }
        return 0;
    }

    // ------------------------------------------------------------------ rivals

    /**
     * @param array{cash:int, worth:int, left:int} $me
     * @param callable(string, array<string,mixed>, string):bool $play
     */
    private function rivals(ComputerContext $c, CornerKingsRuleset $rules, array $me, float $hostile, float $skill, callable $play): void
    {
        ['cash' => $cash, 'worth' => $worth, 'left' => $left] = $me;
        $targets = array_values(array_filter($c->targets(), static fn (array $t): bool => !($t['protected'] ?? false)
            && !($t['friend'] ?? false) && ($t['reach'] ?? true) !== false && (int)($t['score'] ?? 0) > 0));
        if ($targets === [] || $left < 5) {
            return;
        }
        // a rival's cash is taken to be its worth less what its cooks ask, each at what a new cook asks for her hours on average (its stand and
        // style are in the worth too, which the rankings do not separate, so this reads high for a vendor that has built much)
        $corner = $rules->corner();
        $hire = $corner['cooks'];
        $ask = ((int)$hire['rate'][0] + (int)$hire['rate'][1]) / 2 * (array_sum($hire['hours']) / count($hire['hours']));
        $has = static fn (array $t): int => (int)($t['columns']['cooks'] ?? 0);
        $holds = fn (array $t): int => (int)max(0, (int)$t['score'] - $has($t) * $ask);
        $poachable = $this->poachable($c);
        // a vendor of a quiet personality leaves the rest alone, and the rest comes once in a session
        if ($hostile <= 0 || $c->step !== 1 || $c->random->between(0, 1) >= min(0.9, 0.15 * $hostile + 0.1)) {
            return;
        }
        usort($targets, static fn (array $a, array $b): int => $holds($b) <=> $holds($a));
        $rich = $targets[0];
        $theft = $corner['theft'];
        $options = [];
        // a pickpocket is caught one time in ten and loses all it has: worth it only for a vendor with little to lose
        $caught = 1 - (float)$theft['take'] - (float)$theft['nothing'] - (float)$theft['noticed'];
        $options['theft'] = ['value' => (float)$theft['take'] * ((float)$theft['share'][0] + (float)$theft['share'][1]) / 2 * $holds($rich) - $caught * $cash,
            'target' => $rich];
        $close = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['score'] * 10 >= $worth * 7));
        if ($close !== []) {
            $police = $corner['police'];
            $options['police'] = ['value' => (float)$police['chance'] * (float)$police['fine'] * $holds($close[0]), 'target' => $close[0]];
            // a backfire costs a style item: only a vendor that can buy it back, or one that is bold, takes the risk
            $standing = array_values(array_filter($close, static fn (array $t): bool => $has($t) > 0));
            if ($standing !== [] && ($cash >= 40000 || $hostile >= 4)) {
                usort($standing, static fn (array $a, array $b): int => (int)$b['score'] <=> (int)$a['score']);
                $options['sabotage'] = ['value' => 0.06 * (int)$standing[0]['score'] - 0.01 * $worth, 'target' => $standing[0]];
            }
        }
        // the inspector's bribe closes a cook whose number is above her vendor's permits, which the rankings do not show: it
        // goes against the last of the cooks of the rival with the most, for a vendor with cash to spare
        if ($cash >= 20000 && $poachable !== []) {
            $options['bribe'] = ['value' => 0.002 * (int)$poachable[0]['score'], 'target' => $poachable[0]];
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
            $play('bribe', ['target' => $target, 'item' => 'cook_' . $has($options[$action]['target'])], "bribes the inspector against a cook of $name");
            return;
        }
        $play($action, ['target' => $target], "$action on $name");
    }

    /**
     * The rivals a vendor may poach a cook from: those it can reach, that are no friend, are not protected and have cooks (the
     * rankings' column), the ones with most cooks first.
     * @return list<array<string,mixed>>
     */
    private function poachable(ComputerContext $c): array
    {
        $has = static fn (array $t): int => (int)($t['columns']['cooks'] ?? 0);
        $poachable = array_values(array_filter($c->targets(), static fn (array $t): bool => !($t['protected'] ?? false)
            && !($t['friend'] ?? false) && ($t['reach'] ?? true) !== false && (int)($t['score'] ?? 0) > 0 && $has($t) > 0));
        usort($poachable, static fn (array $a, array $b): int => [$has($b), (int)$b['score']] <=> [$has($a), (int)$a['score']]);
        return $poachable;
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
