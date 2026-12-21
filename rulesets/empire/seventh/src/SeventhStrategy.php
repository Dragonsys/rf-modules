<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Seventh;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Engine\Computer\EmpireStrategy;
use RealmForge\Engine\Empire;
use RealmForge\Rulesets\RulesetInterface;

/**
 * How a computer god plays (RealmForge 0.6, docs/RULESETS.md#computer-players): the engine's own strategy for what is not
 * special to the gods (it starts a god again after it has fallen), and this game's own actions played with a god's judgment.
 * Only the engine's computer players load this class; an older engine never asks for it.
 *
 * The engine shows a computer player what a person sees in GET /api/v1/me, which does not carry the god's own state (its
 * enemies, its ally, the gods whose miracles it is safe from). The god reads what it can see (followers, energy, respect,
 * the miracles it has devised, which the ranking columns carry, the actions left, and every rival's followers) and, for the
 * rest, tries a move the game refuses for nothing when it does not fit: a refused move costs no action. (The context also
 * carries the empire's own ruleset state in `extra`, which this class does not read yet.)
 *
 * What it plays, in this order of worth:
 * - Devising the next miracle as soon as the followers pay for it.
 * - Naming an ally (the gods, taken in the order of their numbers, pair off two by two, so two computer gods name each
 *   other) and working with it once a day for the share of followers it gives.
 * - Naming the strongest other god an enemy, and showing respect to the strongest gods that are stronger than it and that it
 *   has not named an enemy.
 * - For the rest of its actions, a miracle on an enemy when the miracle gains the god more than resting would and the
 *   energy is there, and resting otherwise, which also brings the energy back. How often it picks the miracle is the
 *   personality's.
 * - Banishing a god with under 100 followers when the odds are good enough that the Hell of a failure is worth the
 *   chance, and ending a god with none when the god is among the two strongest and a failure would cost it little.
 *
 * It never plays what could end the round: while there are no more gods than the round's end allows for plus two, it
 * names a god's removal only where the god cannot go out of play. Banishing and ending can send the caster to Hell, ending
 * removes a god for good and a miracle can strike one down; with three gods left that would leave two, and two gods go on to
 * the final battle, which ends the round. A miracle that is too weak to strike the god down is always safe.
 */
final class SeventhStrategy implements ComputerStrategy
{
    private EmpireStrategy $base;

    public function __construct(private RulesetInterface $ruleset)
    {
        $this->base = new EmpireStrategy($ruleset);
    }

    public function decide(ComputerContext $c): array
    {
        $e = $c->view['empire'] ?? null;
        $rules = $this->ruleset;
        if (!is_array($e) || ($e['status'] ?? Empire::ACTIVE) !== Empire::ACTIVE || !$c->has('act') || !$rules instanceof SeventhRuleset) {
            return $this->base->decide($c);
        }
        // the engine's strategy plays the game's actions blind: what it does apart from them is kept, they are not
        $moves = array_values(array_filter($this->base->decide($c), static fn (ComputerMove $m): bool => $m->action !== 'act'));
        $left = min((int)($e['turns'] ?? 0), $c->turnBudget);
        $targets = array_values(array_filter($c->targets(), static fn (array $t): bool => ($t['reach'] ?? true) !== false));
        if ($left < 1) {
            return $moves;
        }
        $seventh = $rules->seventh();
        $followers = (int)($e['resources']['followers'] ?? 0);
        $energy = (int)($e['resources']['energy'] ?? 0);
        $respect = (int)($e['resources']['respect'] ?? 0);
        $tier = (int)($e['ranking_columns']['miracles'] ?? 0);
        $skill = EmpireStrategy::SKILL[$c->difficulty] ?? 0.8;
        $hostile = $this->weight($c->personality, 'attack') * $this->aggression($c->personality);
        $friendly = $this->weight($c->personality, 'diplomacy');
        $bold = min(1.0, $hostile > 0 ? 0.25 + 0.15 * $hostile : 0.0);
        // every other god in play, and whether one may leave without the round ending
        $live = 1 + count($c->targets());
        $remaining = $rules->roundRules()['end']['remaining'] ?? null;
        $safe = $remaining === null || $live >= (int)$remaining + 2;
        usort($targets, static fn (array $a, array $b): int => (int)$b['score'] <=> (int)$a['score']);

        $slots = $left;
        $play = static function (string $action, array $params, string $note) use (&$moves, &$slots, $c): bool {
            $move = new ComputerMove('act', ['action' => $action] + $params, $note);
            if ($slots < 1 || $c->wasRefused($move)) {
                return false;
            }
            $moves[] = $move;
            $slots--;
            return true;
        };

        // the next miracle, as soon as the followers pay for it
        if ($tier < count($rules->miracles()) && $followers >= $rules->devisePrice($tier + 1)) {
            $play('devise', [], 'devises the next miracle');
        }
        // the ally, and a day's work with it
        $ally = $friendly > 0 ? $this->partner($c, (int)($e['empire_id'] ?? 0), $targets) : null;
        if ($ally !== null) {
            $play('ally', ['target' => $ally], 'names an ally');
            $play('work', ['target' => $ally], 'works with its ally');
        }
        // the enemy: the strongest of the others, other than the ally, once there is a miracle to work on it
        $enemies = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['empire_id'] !== $ally && (int)$t['score'] > 0));
        $enemy = null;
        if ($bold > 0 && $enemies !== [] && ($tier >= 1 || $followers >= $rules->devisePrice(1))) {
            $enemy = $enemies[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($enemies) - 0.001))];
            $play('enemy', ['target' => (int)$enemy['empire_id']], 'names ' . ($enemy['name'] ?? '') . ' an enemy');
        }
        // respect to a god that is stronger, never to one it has named an enemy
        if ($friendly > 0) {
            foreach ($targets as $t) {
                if ((int)$t['score'] > $followers && (int)$t['empire_id'] !== (int)($enemy['empire_id'] ?? 0)
                    && $play('respect', ['target' => (int)$t['empire_id']], 'shows respect to ' . ($t['name'] ?? ''))) {
                    break;
                }
            }
        }
        // the weak and the fallen: banishing and ending are what a god may do to them
        if ($bold > 0 && $safe) {
            $this->removals($c, $rules, $targets, $ally, $followers, $respect, $tier, $play);
        }
        // what is left of the actions: a miracle or a rest
        $mean = ((float)$seventh['rest']['growth'][0] + (float)$seventh['rest']['growth'][1]) / 2;
        $restValue = $followers * $mean + (int)$seventh['rest']['flat'];
        $max = $rules->energyMax();
        $fill = max(1, $slots);
        $slots = $fill;
        for ($i = 0; $i < $fill; $i++) {
            $strike = $tier >= 1 && $energy >= $rules->miracleCost($tier) && $c->random->between(0, 1) < $bold
                ? $this->striking($c, $rules, $enemies, $enemy, $followers, $tier, $safe, $restValue) : null;
            if ($strike !== null && $play('miracle', ['target' => (int)$strike['empire_id'], 'item' => $rules->miracles()[$tier - 1]],
                'works a miracle on ' . ($strike['name'] ?? ''))) {
                $energy -= $rules->miracleCost($tier);
                continue;
            }
            $play('rest', [], 'rests');
            $energy = min($max, $energy + (int)$seventh['energy']['rest']);
        }
        return $moves;
    }

    /**
     * The god a miracle is worked on: the one the god named, else the strongest of the others, as long as the miracle gains
     * more than a rest, and that god cannot be struck down unless the round can lose a god.
     * @param list<array<string,mixed>> $enemies @param ?array<string,mixed> $named
     * @return ?array<string,mixed>
     */
    private function striking(ComputerContext $c, SeventhRuleset $rules, array $enemies, ?array $named, int $followers, int $tier, bool $safe, float $restValue): ?array
    {
        $luck = $rules->seventh()['miracle']['luck'];
        $power = $tier * sqrt(max(0, $followers));
        foreach ($named !== null ? [$named, ...$enemies] : $enemies as $t) {
            $theirs = (int)$t['score'];
            $lost = min($theirs, $power);
            $value = $lost * $rules->convertShare($tier) + 0.5 * $lost;
            $strikesDown = $theirs <= $power * (float)$luck[1];
            $move = new ComputerMove('act', ['action' => 'miracle', 'target' => (int)$t['empire_id'], 'item' => $rules->miracles()[$tier - 1]]);
            if ($value > $restValue && ($safe || !$strikesDown) && !$c->wasRefused($move)) {
                return $t;
            }
        }
        return null;
    }

    /**
     * Banishing a god with few followers, and ending one with none, when the odds are good and the god can afford the Hell of a failure.
     * @param list<array<string,mixed>> $targets best first @param callable(string, array<string,mixed>, string):bool $play
     */
    private function removals(ComputerContext $c, SeventhRuleset $rules, array $targets, ?int $ally, int $followers, int $respect, int $tier,
        callable $play): void
    {
        $seventh = $rules->seventh();
        $strength = static fn (int $f, int $r, int $t): float => $f * (1 + (float)$seventh['strength']['respect'] * $r + (float)$seventh['strength']['miracle'] * $t);
        $mine = $strength($followers, $respect, $tier);
        $hell = (int)$seventh['restart']['hell'];
        $least = ['easy' => 0.75, 'normal' => 0.65, 'hard' => 0.55][$c->difficulty] ?? 0.65;
        $convert = ((float)$seventh['banish']['convert'][0] + (float)$seventh['banish']['convert'][1]) / 2;
        $best = null;
        foreach ($targets as $t) {
            $theirs = (int)$t['score'];
            if ((int)$t['empire_id'] === $ally || $theirs < 1 || $theirs >= (int)$seventh['banish']['below']) {
                continue;
            }
            // what the other may be worth: its respect and its miracles are not shown, so a fair guess is made
            $other = $strength($theirs, max($respect, 3), min($tier, 3));
            $chance = max((float)$seventh['banish']['chance'][0], min((float)$seventh['banish']['chance'][1], $mine / ($mine + $other)));
            $value = $chance * $theirs * $convert - (1 - $chance) * max(0, $followers - $hell);
            if ($chance >= $least && $value > 0 && ($best === null || $chance > $best[0])) {
                $best = [$chance, $t];
            }
        }
        if ($best !== null) {
            $play('banish', ['target' => (int)$best[1]['empire_id']], 'banishes ' . ($best[1]['name'] ?? ''));
        }
        // ending a god with nothing left: only a god among the two strongest gains by it, and a failure sends it to Hell
        $higher = count(array_filter($targets, static fn (array $t): bool => (int)$t['score'] > $followers));
        if ($higher <= 1 && $followers <= 1.3 * $hell) {
            foreach ($targets as $t) {
                if ((int)$t['score'] === 0 && (int)$t['empire_id'] !== $ally) {
                    $play('end', ['target' => (int)$t['empire_id']], 'ends ' . ($t['name'] ?? ''));
                    break;
                }
            }
        }
    }

    /**
     * The god it names an ally: the gods in the order of their numbers pair off, the first with the second, the third with the
     * fourth, and a last one with the one before it, so two computer gods name each other.
     * @param list<array<string,mixed>> $targets
     */
    private function partner(ComputerContext $c, int $me, array $targets): ?int
    {
        $ids = array_map(static fn (array $t): int => (int)$t['empire_id'], $targets);
        $ids[] = $me;
        sort($ids);
        $i = array_search($me, $ids, true);
        if ($i === false || count($ids) < 2) {
            return null;
        }
        return $ids[$i % 2 === 0 && isset($ids[$i + 1]) ? $i + 1 : $i - 1];
    }

    /** What the personality gives an activity: the ruleset's own priority for it, else the engine's weight. */
    private function weight(string $personality, string $activity): float
    {
        $own = $this->ruleset->computer()['personalities'][$personality]['priorities'][$activity] ?? null;
        $engine = EmpireStrategy::WEIGHTS[$personality] ?? EmpireStrategy::WEIGHTS['builder'];
        return (float)($own ?? $engine[$activity] ?? EmpireStrategy::WEIGHTS['builder'][$activity]);
    }

    /** How ready the personality is to fight: the ruleset's own figure for it, else the one for all of them. */
    private function aggression(string $personality): float
    {
        $hints = $this->ruleset->computer();
        $own = $hints['personalities'][$personality]['aggression'] ?? null;
        return max(0.0, (float)($own ?? $hints['aggression']));
    }
}
