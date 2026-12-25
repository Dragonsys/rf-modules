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
 * special to the gods (it starts a god again after it has fallen, but not one that was ended for good), and this game's own
 * actions played with a god's judgment. Only the engine's computer players load this class; an older engine never asks for it.
 *
 * A god reads its own books: the context's `extra` is the state of the god (the miracles it has devised and the most followers
 * it has had, how many enemies it has named, the ally it named and the day it last worked with it, how many gods' miracles
 * it is safe from), and the view carries its followers, energy and respect, the actions left and every rival's followers.
 * The rankings show a rival's respect and its miracles, which banishing weighs. The target list also carries each god's
 * number (`god`, SeventhRuleset::targetFields(), RealmForge 0.7), which is how the god keeps its enemies, its
 * ally and the gods it has shown respect to, so it knows which rival is which of them. On an older engine the list has no
 * numbers and the god cannot tell: it names the rival the order of the rankings gives (its enemy the strongest, its ally
 * the one the gods' numbers pair it with) and, for a god it has not named in the step, tries a miracle only once, since a
 * miracle on a god that is not its enemy is refused.
 *
 * What it plays, in this order of worth:
 * - Devising the next miracle as soon as the followers pay for it, and not while it is far enough under its peak that
 *   devising would only make it forget its best miracle.
 * - Naming an ally once, whatever its personality (the gods pair off by their numbers, an odd number with the next, so two
 *   computer gods name each other), and a day's work with it, once a day, for the share of followers it gives. A god with an
 *   ally names no other, unless a day's work was refused, which means the pair has changed since a god fell.
 * - Naming the strongest other god an enemy while it may name more, and showing respect to a stronger god that it has not
 *   named an enemy, until every stronger god has been shown it. The next enemy is the one after those already named, so the
 *   game is not asked to name one twice.
 * - For the rest of its actions, a miracle on an enemy when the miracle gains the god more than resting would and the
 *   energy is there, and resting otherwise, which also brings the energy back. How often it picks the miracle is the
 *   personality's. A god far smaller than the striker is worth little to strike, which leaves the weak free to grow.
 * - Banishing a god with under 100 followers when the odds, from the rival's followers, respect and miracles, are good enough
 *   that the Hell of a failure is worth the chance, and ending a god with none when the god is among the two strongest and a
 *   failure would cost it little.
 *
 * While the final battle is on it plays nothing the game would refuse because of it (SeventhRuleset::finalBars()): a god outside it
 * aims no miracle, banishing or ending at either of the two fighting it, and a god in it aims them only at the other. The
 * rankings carry each god's day of the battle, which is how it tells who is in it. The two in it keep striking each other.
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
        // a god that was ended for good may not start again (SeventhRuleset::restartState() refuses it), so there is nothing to try
        if (is_array($e) && ($e['status'] ?? Empire::ACTIVE) !== Empire::ACTIVE && property_exists($c, 'extra') && ($c->extra['fall'] ?? '') === 'ended') {
            return [];
        }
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
        // the final battle: a god in it (a day of it behind it) and one outside may not work a miracle on, banish or end each other
        $final = (int)($extra['final'] ?? $e['ranking_columns']['final'] ?? 0);
        $barred = static fn (array $t): bool => SeventhRuleset::finalBars($final, (int)($t['columns']['final'] ?? 0));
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
        // the ally: named once, and a day's work with it each day (the pair is the one the numbers give, which is the god it
        // named). The numbers pair off the gods still in play, so when one falls they shift, and the god it named may no longer
        // be the one they give. A day's work the game refused says so: the god then names the one the numbers give now, and that
        // god, which finds the same, names it back
        // With the gods' numbers in the list (`god`), the god it named is known: it works with that one, and names the pair the
        // numbers give once the one it named has left play.
        $known = $targets !== [] && array_key_exists('god', $targets[0]);
        $number = static fn (array $t): int => (int)($t['god'] ?? 0);
        $pair = $this->partner($c, (int)($e['empire_id'] ?? 0), $targets);
        $kept = $pair;
        // the gods it named enemies, by their numbers (none known on an older engine)
        $mine = array_values(array_map('intval', is_array($extra['enemies'] ?? null) ? $extra['enemies'] : []));
        $foe = static fn (array $t): bool => in_array($number($t), $mine, true);
        if ($known) {
            foreach ($targets as $t) {
                $pair = (int)$t['empire_id'] === $pair && $foe($t) ? null : $pair;
            }
        }
        if ($known && $allied > 0) {
            $kept = null;
            foreach ($targets as $t) {
                $kept = $number($t) === $allied ? (int)$t['empire_id'] : $kept;
            }
        }
        if ($pair !== null) {
            if ($allied === 0 || $kept === null) {
                $play('ally', ['target' => $pair], $allied === 0 ? 'names an ally' : 'names the god the numbers give it now an ally');
            } elseif (!$worked) {
                // a refused day's work means the god it named has not named it back: it names the god the numbers give now,
                // unless (with the numbers) that is the same god, named already, so the game would refuse it too: it waits instead
                $refused = $c->wasRefused(new ComputerMove('act', ['action' => 'work', 'target' => $kept]));
                if (!$refused) {
                    $play('work', ['target' => $kept], 'works with its ally');
                } elseif (!$known || $pair !== $kept) {
                    $play('ally', ['target' => $pair], 'names the god the numbers give it now an ally');
                }
            }
        }
        $ally = $kept ?? $pair;
        $partners = array_filter([$kept, $pair]);
        // the enemy: the strongest of the others, other than the ally, once there is a miracle to work on it, and while it may
        // name more. Without the gods' numbers in the list (an older engine), the god cannot tell the gods it has named from the
        // rest. It names them in the order of their strength, so those it has named are, as a rule, the strongest: the next is
        // the one after them, and it stops when it has named as many as there are gods to name. (A weaker player picks one at
        // random now and then, which may be a god named already; the game refuses that, once.)
        // with the numbers, the gods it named are the ones whose numbers it keeps, and the next is the strongest of the rest
        // (never its ally or the god the numbers pair it with, who would then be refused as an ally)
        $enemies = array_values(array_filter($targets, static fn (array $t): bool => ($known ? $foe($t) || !in_array((int)$t['empire_id'], $partners, true)
            : (int)$t['empire_id'] !== $ally) && (int)$t['score'] > 0));
        $foes = $known ? array_values(array_filter($enemies, $foe)) : array_slice($enemies, 0, $had);
        $rest = $known ? array_values(array_filter($enemies, static fn (array $t): bool => !$foe($t))) : array_slice($enemies, $had);
        $named = $known ? array_map(static fn (array $t): int => (int)$t['empire_id'], array_values(array_filter($targets, $foe)))
            : array_map(static fn (array $t): int => (int)$t['empire_id'], $foes);
        $enemy = null;
        if ($bold > 0 && $rest !== [] && ($tier >= 1 || $followers >= $rules->devisePrice(1)) && $had < (int)$seventh['enemies']['max']) {
            $pool = $known ? $rest : $enemies;
            $enemy = $c->random->between(0, 1) < $skill ? $rest[0] : $pool[(int)floor($c->random->between(0, count($pool) - 0.001))];
            $play('enemy', ['target' => (int)$enemy['empire_id']], 'names ' . ($enemy['name'] ?? '') . ' an enemy');
        }
        // respect to a god that is stronger, never to one it has named an enemy, and not when every stronger god is already shown
        // it. It goes in the order of strength, so the gods it has shown respect to are, as a rule, the first it may, and the
        // enemies it has named are the strongest of all: it leaves out both
        if ($friendly > 0) {
            $stronger = array_values(array_filter($targets, static fn (array $t): bool => (int)$t['score'] > $followers
                && !in_array((int)$t['empire_id'], $named, true) && (int)$t['empire_id'] !== (int)($enemy['empire_id'] ?? 0)));
            // with the numbers it leaves out just the gods whose respect still holds; without, as many of the first as it has shown
            $shield = is_array($extra['shield'] ?? null) ? $extra['shield'] : [];
            $unshown = $known ? array_values(array_filter($stronger, static fn (array $t): bool => (int)($shield[$number($t)] ?? 0) <= $c->now))
                : array_slice($stronger, $safeFrom);
            foreach ($unshown as $t) {
                if ($play('respect', ['target' => (int)$t['empire_id']], 'shows respect to ' . ($t['name'] ?? ''))) {
                    break;
                }
            }
        }
        // the weak and the fallen: banishing and ending are what a god may do to them
        if ($bold > 0 && $safe) {
            $this->removals($c, $rules, $targets, $ally, $followers, $respect, $tier, $play, $barred);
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
                ? $this->striking($c, $rules, $foes, $enemy, $foes !== [], $hp, $followers, $tier, $safe, $restValue, $barred) : null;
            // a god it knows it named is sure; without the numbers only the one it names in this step is
            $sure = $strike !== null && (($enemy !== null && $strike['empire_id'] === $enemy['empire_id'])
                || ($known && in_array((int)$strike['empire_id'], $named, true)));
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
     * The god a miracle is worked on: the one the god named, else (when it may have named others before) the first of the
     * enemies it is taken to have named (the strongest first), as long as the miracle gains more than a rest (a god far
     * smaller or far bigger than itself is worth less), that god is not yet brought to nothing ($hp, by number: what
     * the miracles worked in this step are expected to leave it) and cannot be struck down unless the round can lose a god.
     * A god the final battle keeps it from is passed over (the closure says which).
     * @param list<array<string,mixed>> $enemies @param ?array<string,mixed> $named @param array<int,int> $hp @param callable(array<string,mixed>):bool $barred
     * @return ?array<string,mixed>
     */
    private function striking(ComputerContext $c, SeventhRuleset $rules, array $enemies, ?array $named, bool $others, array $hp, int $followers, int $tier,
        bool $safe, float $restValue, callable $barred): ?array
    {
        $luck = $rules->seventh()['miracle']['luck'];
        $power = $tier * sqrt(max(0, $followers));
        $named = $named === null ? [] : [$named];
        foreach ($others ? [...$named, ...$enemies] : $named as $t) {
            $theirs = $hp[(int)$t['empire_id']] ?? 0;
            if ($theirs < 1 || $barred($t)) {
                continue;
            }
            $lost = min($theirs, $power);
            $value = $lost * ($rules->convertShare($tier) + 0.5 * min($theirs, $followers) / max(1, $theirs, $followers));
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
     * @param callable(array<string,mixed>):bool $barred whether the final battle keeps the god from acting on a target
     */
    private function removals(ComputerContext $c, SeventhRuleset $rules, array $targets, ?int $ally, int $followers, int $respect, int $tier,
        callable $play, callable $barred): void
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
            if ((int)$t['empire_id'] === $ally || $theirs < 1 || $theirs >= (int)$seventh['banish']['below'] || $barred($t)) {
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
                if ((int)$t['score'] === 0 && (int)$t['empire_id'] !== $ally && !$barred($t)) {
                    $play('end', ['target' => (int)$t['empire_id']], 'ends ' . ($t['name'] ?? ''));
                    break;
                }
            }
        }
    }

    /**
     * The god it names an ally. The gods pair off by their numbers, an odd number with the next one (1 and 2, 3 and 4), so two
     * computer gods name each other and the pairs keep when another god falls. A god whose twin is not in play pairs with the
     * other gods that have none, in the order of their numbers; one left alone names the god before it (or after it, with none
     * before).
     * @param list<array<string,mixed>> $targets
     */
    private function partner(ComputerContext $c, int $me, array $targets): ?int
    {
        $ids = array_map(static fn (array $t): int => (int)$t['empire_id'], $targets);
        $ids[] = $me;
        sort($ids);
        if (count($ids) < 2) {
            return null;
        }
        $twin = static fn (int $id): int => $id % 2 === 1 ? $id + 1 : $id - 1;
        if (in_array($twin($me), $ids, true)) {
            return $twin($me);
        }
        $odd = array_values(array_filter($ids, static fn (int $id): bool => !in_array($twin($id), $ids, true)));
        $i = array_search($me, $odd, true);
        if ($i !== false && count($odd) > 1) {
            return $odd[$i % 2 === 0 && isset($odd[$i + 1]) ? $i + 1 : $i - 1];
        }
        $before = array_filter($ids, static fn (int $id): bool => $id < $me);
        return $before !== [] ? max($before) : min(array_filter($ids, static fn (int $id): bool => $id > $me));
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
