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
     * An op now and then, with the lord's informers.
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
            $turns = $def['turns'] ?? 1;
            $agents = (int)($e['units'][(string)($def['agent'] ?? '')] ?? 0);   // the op names the unit that casts it
            if ($agents < 1 || (is_array($turns) ? (int)max($turns) : (int)$turns) > $c->turnBudget || ($def['target'] ?? 'enemy') === 'raiders') {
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
     * A rival to act on: not in protection, out of range, a friend or out of reach, and not far above the lord's own score; a
     * hard lord picks the strongest, an easy one anyone.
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
