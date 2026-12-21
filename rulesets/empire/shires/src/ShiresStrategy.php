<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Shires;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Engine\Computer\EmpireStrategy;
use RealmForge\Engine\Empire;
use RealmForge\Rulesets\RulesetInterface;

/**
 * How a computer lord plays (RealmForge 0.6, docs/RULESETS.md#computer-players): the engine's own strategy for everything it
 * reads from the config (fields, troops, the days of work and study, treaties), with what it cannot do for this game added.
 * Only the engine's computer players load this class; an older engine never asks for it.
 *
 * - **Wars.** Attacks need a declared war (`diplomacy.require_war`), which the engine's strategy never declares, so a computer
 *   lord's attacks would all be refused. The lord declares war on the one it is about to attack (a war already declared is
 *   refused for nothing).
 * - **Informers.** An op names the unit that casts it (`informer`), which the engine's strategy takes for a role, so it never
 *   casts one. The lord casts its own: a scouting of a rival now and then, and what hurts a rival (desertion, a granary or a
 *   cottage burned, low spirits, unrest) for a lord who likes to fight.
 */
final class ShiresStrategy implements ComputerStrategy
{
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
        foreach ($this->base->decide($c) as $move) {
            if ($move->action === 'cast') {
                continue;   // the engine's strategy casts none here; if a later one does, the lord's own below stand in for it
            }
            if ($move->action === 'attack' && $c->has('declare_war')) {
                $war = new ComputerMove('declare_war', ['target' => (int)$move->params['target']], 'declares war');
                if (!$c->wasRefused($war)) {
                    $moves[] = $war;
                }
            }
            $moves[] = $move;
        }
        if ($c->step === 0) {
            array_push($moves, ...$this->ops($c, $e, EmpireStrategy::SKILL[$c->difficulty] ?? 0.8));
        }
        return $moves;
    }

    /**
     * An op now and then, with the lord's informers: the chance of one is the personality's weight for ops; the op is the best
     * one the informers can cast as often as the difficulty plays well, and any of them otherwise.
     * @param array<string,mixed> $e
     * @return list<ComputerMove>
     */
    private function ops(ComputerContext $c, array $e, float $skill): array
    {
        $weights = $this->weights($c->personality);
        if (!$c->has('cast') || $this->ruleset->ops() === [] || $weights['ops'] <= 0 || (int)($e['protected_turns'] ?? 0) > 0
            || $c->random->between(0, 1) >= min(0.9, 0.12 * $weights['ops'] + 0.1)) {
            return [];
        }
        $worth = $this->worth($c, $e, $weights);
        if ($worth === []) {
            return [];
        }
        arsort($worth);
        $order = array_keys($worth);
        $op = (string)$order[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($order) - 0.001))];
        if (($this->ruleset->ops()[$op]['target'] ?? 'enemy') === 'self') {
            return [new ComputerMove('cast', ['op' => $op], "casts $op")];
        }
        $rival = $this->rival($c, $e);
        return $rival === null ? [] : [new ComputerMove('cast', ['op' => $op, 'target' => (int)$rival['empire_id']], "$op on " . ($rival['name'] ?? ''))];
    }

    /**
     * The engine's weights for the personality, with the ruleset's own priorities over them.
     * @return array<string,float>
     */
    private function weights(string $personality): array
    {
        $own = $this->ruleset->computer()['personalities'][$personality]['priorities'] ?? [];
        return array_merge(EmpireStrategy::WEIGHTS[$personality] ?? EmpireStrategy::WEIGHTS['builder'], $own);
    }

    /**
     * What each op the informers can cast is worth to the lord: a scouting less than a harm to a lord who likes to fight, a
     * blessing on itself by how much it likes to build. Ops it has no informer for, cannot finish in the session or that are for
     * raiders are left out.
     * @param array<string,mixed> $e
     * @param array<string,float> $weights
     * @return array<string,float>
     */
    private function worth(ComputerContext $c, array $e, array $weights): array
    {
        $worth = [];
        foreach ($this->ruleset->ops() as $op => $def) {
            $turns = $def['turns'] ?? 1;
            $informers = (int)($e['units'][(string)($def['agent'] ?? '')] ?? 0);   // the op names the unit that casts it
            $against = $def['target'] ?? 'enemy';
            if ($informers < 1 || $against === 'raiders' || (is_array($turns) ? (int)max($turns) : (int)$turns) > $c->turnBudget) {
                continue;
            }
            $effect = (string)($def['effect'] ?? '');
            $worth[(string)$op] = match (true) {
                $against === 'self' => in_array($effect, ['modifier', 'grant'], true) ? 2.0 + 0.3 * $weights['build'] : 0.5,
                $effect === 'reveal' => 1.0 + 0.2 * $weights['attack'],
                $effect === 'steal' => 0.5 + 0.5 * $weights['attack'],
                default => 0.3 + 0.7 * $weights['attack'],
            };
        }
        return $worth;
    }

    /**
     * A rival to act on: one the lord can reach (not in protection, out of range, a friend or out of reach) and whose score is
     * at most double its own; a hard lord picks the strongest of them, an easy one anyone.
     * @param array<string,mixed> $e
     * @return ?array<string,mixed>
     */
    private function rival(ComputerContext $c, array $e): ?array
    {
        $ceiling = 2 * max(1, (int)($e['score'] ?? 1));
        $within = [];
        foreach ($c->targets() as $t) {
            $open = !($t['protected'] ?? false) && !($t['range'] ?? false) && !($t['friend'] ?? false) && ($t['reach'] ?? true) !== false;
            if ($open && (int)$t['score'] <= $ceiling) {
                $within[] = $t;
            }
        }
        if ($within === []) {
            return null;
        }
        if ($c->difficulty !== 'hard') {
            return $within[(int)floor($c->random->between(0, count($within) - 0.001))];
        }
        $strongest = $within[0];
        foreach ($within as $t) {
            $strongest = (int)$t['score'] > (int)$strongest['score'] ? $t : $strongest;
        }
        return $strongest;
    }
}
