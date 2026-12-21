<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Baronies;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Engine\Computer\EmpireStrategy;
use RealmForge\Engine\Empire;
use RealmForge\Rulesets\RulesetInterface;

/**
 * How a computer baron plays (RealmForge 0.6, docs/RULESETS.md#computer-players): the engine's own strategy for everything it
 * reads from the config (regions, troops, the ration market, treaties, raids), with what it cannot do for this game added.
 * Only the engine's computer players load this class; an older engine never asks for it.
 *
 * - **Wars.** Attacks need a declared war (`diplomacy.require_war`), which the engine's strategy never declares, so a computer
 *   baron's attacks would all be refused. The baron declares war on the one it is about to attack (a war already declared is
 *   refused for nothing).
 * - **Spies.** An op names the unit that casts it (`spy`), which the engine's strategy takes for a role, so it never casts one.
 *   The baron casts its own: a scouting of a rival now and then, the dearer ones against a rival it means harm, and it scouts a
 *   raider camp before it raids it.
 * - **Gold for support, morale and waste.** A feast and a bounty (10,000 gold for 10 points of support or morale) and clearing
 *   waste (500 gold a region) cost more gold than the engine's strategy weighs them worth. The baron clears the waste a missile
 *   left first, since a region is dear to buy, holds a feast when the people are not loyal and gold allows, and gives a bounty when
 *   the troops have lost heart and there are troops to fight.
 *
 * What the baron may spend on these in a session is a share of its gold that the difficulty sets, the way the engine's does.
 */
final class BaronyStrategy implements ComputerStrategy
{
    /** The share of its gold a difficulty spends on feasts, bounties and clearing waste in a session. */
    private const THRIFT = ['easy' => 0.3, 'normal' => 0.4, 'hard' => 0.5];

    private EmpireStrategy $base;

    public function __construct(private RulesetInterface $ruleset)
    {
        $this->base = new EmpireStrategy($ruleset);
    }

    public function decide(ComputerContext $c): array
    {
        $e = $c->view['empire'] ?? null;
        if (!is_array($e) || ($e['status'] ?? Empire::ACTIVE) !== Empire::ACTIVE) {
            return $this->base->decide($c);
        }
        $skill = EmpireStrategy::SKILL[$c->difficulty] ?? 0.8;
        $moves = [];
        if ($c->step === 0) {
            array_push($moves, ...$this->gold($c, $e, $skill));
        }
        foreach ($this->base->decide($c) as $move) {
            if ($move->action === 'cast') {
                continue;   // the engine's strategy casts none here; if a later one does, the baron's own below stand in for it
            }
            if ($move->action === 'attack' && $c->has('declare_war')) {
                $war = new ComputerMove('declare_war', ['target' => (int)$move->params['target']], 'declares war');
                if (!$c->wasRefused($war)) {
                    $moves[] = $war;
                }
            }
            if ($move->action === 'raid' && $c->has('scout') && $this->spies($e) > 0 && isset($this->ruleset->ops()['scout_camp'])) {
                $moves[] = new ComputerMove('scout', ['op' => 'scout_camp', 'camp' => (string)$move->params['camp']], 'scouts the camp');
            }
            $moves[] = $move;
        }
        if ($c->step === 0) {
            array_push($moves, ...$this->ops($c, $e, $skill));
        }
        return $moves;
    }

    /** @param array<string,mixed> $e */
    private function spies(array $e): int
    {
        return (int)($e['units']['spy'] ?? 0);
    }

    // ------------------------------------------------------------------ gold: waste, support, morale

    /**
     * @param array<string,mixed> $e
     * @return list<ComputerMove>
     */
    private function gold(ComputerContext $c, array $e, float $skill): array
    {
        if (!$c->has('act')) {
            return [];
        }
        $actions = $this->ruleset->rulesetActions();
        $gold = (int)($e['resources']['gold'] ?? 0);
        $budget = (int)floor($gold * (self::THRIFT[$c->difficulty] ?? 0.4));
        $moves = [];
        // waste a missile left: cleared into the kind of region the baron likes best
        $waste = (int)($e['land']['waste'] ?? 0);
        $each = (int)($actions['clear_waste']['cost']['gold'] ?? 0);
        if ($waste > 0 && $each > 0 && isset($actions['clear_waste']) && $budget >= $each) {
            $acres = min($waste, $actions['clear_waste']['max_amount'], intdiv($budget, $each));
            $moves[] = new ComputerMove('act', ['action' => 'clear_waste', 'item' => $this->region($c, $e, $actions['clear_waste']['items'], $skill),
                'amount' => $acres], "clears $acres regions of waste");
            $budget -= $acres * $each;
        }
        // a feast when the people are not loyal: to loyal, and only where it pays (salt coasts make less the less they love, and
        // rioting and civil war are worth ending whatever the land)
        $support = (int)($e['meters']['support'] ?? 100);
        $coast = (int)($e['land']['coast'] ?? 0);
        $loyal = ($e['unrest'] ?? 'loyal') === 'loyal';
        $each = (int)($actions['feast']['cost']['gold'] ?? 0);
        if (isset($actions['feast']) && !$loyal && $each > 0 && ($coast > 0 || $support < 60)) {
            $amount = min($actions['feast']['max_amount'], (int)ceil((90 - $support) / 10), intdiv($budget, $each));
            if ($amount > 0) {
                $moves[] = new ComputerMove('act', ['action' => 'feast', 'amount' => $amount], 'holds a feast');
                $budget -= $amount * $each;
            }
        }
        // a bounty when the troops are in low spirits and the baron has troops
        $morale = (int)($e['meters']['morale'] ?? 100);
        $each = (int)($actions['bounty']['cost']['gold'] ?? 0);
        if (isset($actions['bounty']) && $each > 0 && $morale < 75 && $this->troops($e) > 0) {
            $amount = min($actions['bounty']['max_amount'], (int)ceil((90 - $morale) / 10), intdiv($budget, $each));
            if ($amount > 0) {
                $moves[] = new ComputerMove('act', ['action' => 'bounty', 'amount' => $amount], 'pays the troops a bounty');
            }
        }
        return $moves;
    }

    /** @param array<string,mixed> $e */
    private function troops(array $e): int
    {
        $n = 0;
        foreach ($this->ruleset->units() as $key => $def) {
            if (($def['role'] ?? 'military') === 'military' && (float)($def['attack'] ?? 0) + (float)($def['defence'] ?? 0) > 0) {
                $n += (int)($e['units'][$key] ?? 0);
            }
        }
        return $n;
    }

    /**
     * The kind of region to clear waste into: what a region makes and houses, in gold's terms (food counts for more when the
     * stores are low), the best as often as the difficulty plays well and any of them otherwise.
     * @param array<string,mixed> $e @param list<string> $items
     */
    private function region(ComputerContext $c, array $e, array $items, float $skill): string
    {
        $food = $this->ruleset->resourceWithRole('food');
        $short = $food !== null && (int)($e['resources'][$food] ?? 0) < 20 * (int)($e['population'] ?? 0) / 100;
        $scores = [];
        foreach ($items as $type) {
            $def = $this->ruleset->landTypes()[$type] ?? [];
            $v = (float)($def['housing'] ?? 0) * 0.3;
            foreach ((array)($def['produces'] ?? []) as $what => $amount) {
                $isUnit = isset($this->ruleset->units()[$what]);
                $v += (float)$amount * match (true) {
                    $what === $this->ruleset->resourceWithRole('money') => 1.0,
                    $what === $food => $short ? 3.0 : 0.5,
                    $isUnit => 4.0,
                    default => 0.4,
                };
            }
            $scores[(string)$type] = $v;
        }
        arsort($scores);
        $keys = array_keys($scores);
        return (string)$keys[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($keys) - 0.001))];
    }

    // ------------------------------------------------------------------ spies

    /**
     * An op now and then: a blessing on the barony, a scouting of a rival, and what hurts a rival for a baron who likes to fight.
     * @param array<string,mixed> $e
     * @return list<ComputerMove>
     */
    private function ops(ComputerContext $c, array $e, float $skill): array
    {
        $ops = $this->ruleset->ops();
        $weights = array_merge(EmpireStrategy::WEIGHTS[$c->personality] ?? EmpireStrategy::WEIGHTS['builder'],
            $this->ruleset->computer()['personalities'][$c->personality]['priorities'] ?? []);
        if (!$c->has('cast') || $ops === [] || $weights['ops'] <= 0 || (int)($e['protected_turns'] ?? 0) > 0
            || $c->random->between(0, 1) >= min(0.9, 0.12 * $weights['ops'] + 0.1)) {
            return [];
        }
        $scores = [];
        foreach ($ops as $key => $def) {
            $affordable = true;
            foreach ((array)($def['cost'] ?? []) as $resource => $amount) {
                $affordable = $affordable && (int)($e['resources'][$resource] ?? 0) >= (int)$amount * 2;
            }
            $turns = $def['turns'] ?? 1;
            $agents = (int)($e['units'][(string)($def['agent'] ?? '')] ?? 0);   // the op names the unit that casts it
            if (!$affordable || $agents < 1 || (is_array($turns) ? (int)max($turns) : (int)$turns) > $c->turnBudget
                || ($def['target'] ?? 'enemy') === 'raiders') {
                continue;
            }
            $effect = (string)($def['effect'] ?? '');
            $scores[(string)$key] = match (true) {
                ($def['target'] ?? 'enemy') === 'self' => in_array($effect, ['modifier', 'grant'], true) ? 2.0 + 0.3 * $weights['build'] : 0.5,
                $effect === 'reveal' => 1.0 + 0.2 * $weights['attack'],
                $effect === 'steal' => 0.5 + 0.5 * $weights['attack'],
                default => 0.3 + 0.7 * $weights['attack'],
            };
        }
        if ($scores === []) {
            return [];
        }
        arsort($scores);
        $keys = array_keys($scores);
        $key = (string)$keys[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($keys) - 0.001))];
        if (($ops[$key]['target'] ?? 'enemy') === 'self') {
            return [new ComputerMove('cast', ['op' => $key], "casts $key")];
        }
        $target = $this->rival($c, $e);
        return $target === null ? [] : [new ComputerMove('cast', ['op' => $key, 'target' => (int)$target['empire_id']], "$key on " . ($target['name'] ?? ''))];
    }

    /**
     * A rival to act on: not in protection, out of range, a friend or out of reach, and not far above the baron's own score; a
     * hard baron picks the strongest, an easy one anyone.
     * @param array<string,mixed> $e
     * @return ?array<string,mixed>
     */
    private function rival(ComputerContext $c, array $e): ?array
    {
        $mine = max(1, (int)($e['score'] ?? 1));
        $pool = array_values(array_filter($c->targets(), static fn (array $t): bool => !($t['protected'] ?? false) && !($t['range'] ?? false)
            && !($t['friend'] ?? false) && ($t['reach'] ?? true) !== false && (int)$t['score'] <= $mine * 2));
        if ($pool === []) {
            return null;
        }
        if ($c->difficulty === 'hard') {
            usort($pool, static fn (array $a, array $b): int => (int)$b['score'] <=> (int)$a['score']);
            return $pool[0];
        }
        return $pool[(int)floor($c->random->between(0, count($pool) - 0.001))];
    }
}
