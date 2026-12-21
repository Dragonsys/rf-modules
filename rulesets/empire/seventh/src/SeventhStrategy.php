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
 * A god reads its own books: the context's `extra` is the state of the god (the miracles it has devised and the most followers
 * it has had, how many enemies it has named, the ally it named and the day it last worked with it, how many gods' miracles
 * it is safe from), and the view carries its followers, energy and respect, the actions left and every rival's followers.
 * The rankings show a rival's respect and its miracles, which banishing weighs. They do not show its number, which is how the
 * god keeps its enemies and its ally, so the god cannot tell which rival is which of them: it names the rival the order of the
 * rankings gives (its enemy the strongest, its ally the one the gods' numbers pair it with) and, for a god it has not named
 * in the step, tries a miracle only once, since a miracle on a god that is not its enemy is refused.
 *
 * What it plays, in this order of worth:
 * - Devising the next miracle as soon as the followers pay for it, and not while it is far enough under its peak that
 *   devising would only make it forget its best miracle.
 * - Naming an ally once (the gods, taken in the order of their numbers, pair off two by two, so two computer gods name each
 *   other), and a day's work with it, once a day, for the share of followers it gives. A god with an ally names no other.
 * - Naming the strongest other god an enemy while it may name more, and showing respect to a stronger god that it has not
 *   named an enemy, until every stronger god has been shown it.
 * - For the rest of its actions, a miracle on an enemy when the miracle gains the god more than resting would and the
 *   energy is there, and resting otherwise, which also brings the energy back. How often it picks the miracle is the
 *   personality's.
 * - Banishing a god with under 100 followers when the odds, from the rival's followers, respect and miracles, are good enough
 *   that the Hell of a failure is worth the chance, and ending a god with none when the god is among the two strongest and a
 *   failure would cost it little.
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
        // the god's own books: its miracles, its peak, how many enemies it has named, its ally, the day it last worked with it
        // and how many gods' miracles it is safe from
        $extra = property_exists($c, 'extra') ? $c->extra : [];
        $tier = max(0, min(count($rules->miracles()), (int)($extra['tier'] ?? $e['ranking_columns']['miracles'] ?? 0)));
        $peak = (int)($extra['peak'] ?? $followers);
        $had = count(is_array($extra['enemies'] ?? null) ? $extra['enemies'] : []);
        $allied = (int)($extra['ally'] ?? 0);
        $worked = $allied > 0 && (int)($extra['worked'][$allied] ?? -1) === intdiv($c->now, 86400);
        $safeFrom = count(array_filter(is_array($extra['shield'] ?? null) ? $extra['shield'] : [], static fn ($until): bool => (int)$until > $c->now));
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

        // the next miracle, as soon as the followers pay for it (a god far under its peak would forget its top one instead)
        $forgets = $tier > 0 && $followers < $peak * (float)$seventh['devise']['forget_below'];
        if ($tier < count($rules->miracles()) && !$forgets && $followers >= $rules->devisePrice($tier + 1)) {
            $play('devise', [], 'devises the next miracle');
        }
        // the ally: named once, and a day's work with it each day (the pair is the one the numbers give, which is the god it named)
        $ally = $friendly > 0 || $allied > 0 ? $this->partner($c, (int)($e['empire_id'] ?? 0), $targets) : null;
        if ($ally !== null && $friendly > 0) {
            if ($allied === 0) {
                $play('ally', ['target' => $ally], 'names an ally');
            } elseif (!$worked) {
                $play('work', ['target' => $ally], 'works with its ally');
            }
        }
        // the enemy: the strongest of the others, other than the ally, once there is a miracle to work on it, and while it may
        // name more. The game shows no god's number, so a god it may not name more of (or one it has named already) is struck
        // only as the one it tries, once a step, and a god named again is refused once and then left alone
        $enemies = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['empire_id'] !== $ally && (int)$t['score'] > 0));
        $enemy = null;
        if ($bold > 0 && $enemies !== [] && ($tier >= 1 || $followers >= $rules->devisePrice(1)) && $had < (int)$seventh['enemies']['max']) {
            $enemy = $enemies[$c->random->between(0, 1) < $skill ? 0 : (int)floor($c->random->between(0, count($enemies) - 0.001))];
            $play('enemy', ['target' => (int)$enemy['empire_id']], 'names ' . ($enemy['name'] ?? '') . ' an enemy');
        }
        // respect to a god that is stronger, never to one it has named an enemy, and not when every stronger god is already shown it
        if ($friendly > 0) {
            $stronger = array_filter($targets, static fn (array $t): bool => (int)$t['score'] > $followers);
            foreach (count($stronger) > $safeFrom ? $stronger : [] as $t) {
                if ((int)$t['empire_id'] !== (int)($enemy['empire_id'] ?? 0)
                    && $play('respect', ['target' => (int)$t['empire_id']], 'shows respect to ' . ($t['name'] ?? ''))) {
                    break;
                }
            }
        }
        // the weak and the fallen: banishing and ending are what a god may do to them
        if ($bold > 0 && $safe) {
            $this->removals($c, $rules, $targets, $ally, $followers, $respect, $tier, $play);
        }
        // what is left of the actions: a miracle or a rest. The god it named is its enemy; a god it may have named in an
        // earlier step is only a guess, tried once in a step, since a miracle on a god that is not its enemy is refused. A
        // god the miracles are expected to have brought to nothing is left alone, since the game refuses a miracle on it
        $mean = ((float)$seventh['rest']['growth'][0] + (float)$seventh['rest']['growth'][1]) / 2;
        $restValue = $followers * $mean + (int)$seventh['rest']['flat'];
        $max = $rules->energyMax();
        $power = $tier * sqrt(max(0, $followers)) * (float)$seventh['miracle']['luck'][1];
        $hp = array_column(array_map(static fn (array $t): array => [(int)$t['empire_id'], (int)$t['score']], $enemies), 1, 0);
        $guessed = false;
        for ($i = 0, $fill = $slots; $i < $fill; $i++) {
            $strike = $tier >= 1 && $energy >= $rules->miracleCost($tier) && $c->random->between(0, 1) < $bold
                ? $this->striking($c, $rules, $enemies, $enemy, $had > 0, $hp, $followers, $tier, $safe, $restValue) : null;
            $sure = $strike !== null && $enemy !== null && $strike['empire_id'] === $enemy['empire_id'];
            if ($strike !== null && ($sure || !$guessed)
                && $play('miracle', ['target' => (int)$strike['empire_id'], 'item' => $rules->miracles()[$tier - 1]], 'works a miracle on ' . ($strike['name'] ?? ''))) {
                $energy -= $rules->miracleCost($tier);
                $hp[(int)$strike['empire_id']] -= (int)ceil($power);
                $guessed = $guessed || !$sure;
                continue;
            }
            $play('rest', [], 'rests');
            $energy = min($max, $energy + (int)$seventh['energy']['rest']);
        }
        return $moves;
    }

    /**
     * The god a miracle is worked on: the one the god named, else (when it may have named others before) the strongest of the
     * others, as long as the miracle gains more than a rest, that god is not yet brought to nothing ($hp, by number: what
     * the miracles worked in this step are expected to leave it) and cannot be struck down unless the round can lose a god.
     * @param list<array<string,mixed>> $enemies @param ?array<string,mixed> $named @param array<int,int> $hp
     * @return ?array<string,mixed>
     */
    private function striking(ComputerContext $c, SeventhRuleset $rules, array $enemies, ?array $named, bool $others, array $hp, int $followers, int $tier,
        bool $safe, float $restValue): ?array
    {
        $luck = $rules->seventh()['miracle']['luck'];
        $power = $tier * sqrt(max(0, $followers));
        $named = $named === null ? [] : [$named];
        foreach ($others ? [...$named, ...$enemies] : $named as $t) {
            $theirs = $hp[(int)$t['empire_id']] ?? 0;
            if ($theirs < 1) {
                continue;
            }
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
            // what the other is worth: the rankings show its respect and its miracles
            $other = $strength($theirs, (int)($t['columns']['respect'] ?? 0), (int)($t['columns']['miracles'] ?? 0));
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
