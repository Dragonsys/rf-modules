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
 * reads from the config (regions, troops, the ration market, treaties, the war before an attack, the spies' ops, raids), with
 * what it cannot do for this game added. Only the engine's computer players load this class; an older engine never asks for it.
 *
 * - **Gold for support, morale and waste.** A feast and a bounty (10,000 gold for 10 points of support or morale) and clearing
 *   waste (500 gold a region) cost more gold than the engine's strategy weighs them worth. The baron clears the waste a missile
 *   left first, since a region is dear to buy, holds a feast when the people are not loyal and gold allows, and gives a bounty when
 *   the troops have lost heart and there are troops to fight.
 * - **Scouting a camp.** The engine's strategy raids a raider camp blind. A baron with spies scouts the camp first.
 * - **Targets in range.** The engine's strategy picks any rival it is at war with, and every attack here needs a war. A baron
 *   sends no battle for land at a barony beneath the score range, where a win would take nothing.
 * - **Missiles it has.** The engine's strategy picks a missile strike without looking at whether the baron has a missile to
 *   launch, and the launch is refused. A baron with none of that missile sends an assault on the same target instead, with the
 *   troops the engine's strategy would send.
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
        $moves = [];
        if ($c->step === 0) {
            array_push($moves, ...$this->gold($c, $e, EmpireStrategy::SKILL[$c->difficulty] ?? 0.8));
        }
        $scout = $c->has('scout') && (int)($e['units']['spy'] ?? 0) > 0 && isset($this->ruleset->ops()['scout_camp']);
        foreach ($this->base->decide($c) as $move) {
            if ($scout && $move->action === 'raid') {
                $moves[] = new ComputerMove('scout', ['op' => 'scout_camp', 'camp' => (string)$move->params['camp']], 'scouts the camp');
            }
            if ($move->action === 'attack') {
                $move = $this->armed($move, $e);
                $move = $move === null || $this->beneath($move, $c, $e) ? null : $move;
                if ($move === null) {
                    continue;
                }
            }
            $moves[] = $move;
        }
        return $moves;
    }

    /**
     * Whether a battle for land would be fought against a barony beneath the score range, where a win takes nothing
     * (BaronyRuleset::beneath()): the engine's strategy picks targets at war whatever their score.
     * @param array<string,mixed> $e
     */
    private function beneath(ComputerMove $move, ComputerContext $c, array $e): bool
    {
        $type = (string)($move->params['type'] ?? '');
        if (($this->ruleset->attackTypes()[$type]['takes'] ?? null) !== 'land') {
            return false;
        }
        $ratio = (float)($this->ruleset->combat()['min_score_ratio'] ?? 0);
        foreach ($c->targets() as $t) {
            if ((int)($t['empire_id'] ?? 0) === (int)($move->params['target'] ?? -1)) {
                return (int)($t['score'] ?? 0) < $ratio * (int)($e['score'] ?? 0);
            }
        }
        return false;
    }

    /**
     * An attack that uses up a missile the baron doesn't have becomes an assault on the same target (most of the troops that may
     * take part, as the engine's strategy sends them), or nothing when there are no troops to send.
     * @param array<string,mixed> $e
     */
    private function armed(ComputerMove $move, array $e): ?ComputerMove
    {
        $types = $this->ruleset->attackTypes();
        foreach ((array)($types[(string)($move->params['type'] ?? '')]['consumes'] ?? []) as $unit => $n) {
            if ((int)($e['units'][$unit] ?? 0) >= (int)ceil((float)$n)) {
                continue;
            }
            $units = [];
            foreach ((array)($types['assault']['attackers'] ?? []) as $k) {
                $have = (int)($e['units'][$k] ?? 0);
                if ($have > 0 && (float)($this->ruleset->units()[$k]['attack'] ?? 0) > 0) {
                    $units[(string)$k] = max(1, (int)floor($have * 0.7));
                }
            }
            return $units === [] ? null : new ComputerMove('attack', ['target' => $move->params['target'], 'type' => 'assault',
                'units' => $units], $move->note);
        }
        return $move;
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
}
