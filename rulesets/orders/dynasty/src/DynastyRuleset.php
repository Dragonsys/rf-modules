<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Dynasty;

use RealmForge\Core\Random;
use RealmForge\Orders\Board;
use RealmForge\Orders\BoardView;
use RealmForge\Orders\OrderDraft;
use RealmForge\Orders\RoundOutcome;
use RealmForge\Orders\Rulesets\ConfigOrdersRuleset;
use RealmForge\Orders\SettleResult;
use RealmForge\Orders\SideState;
use RealmForge\Orders\TurnOutcome;

/**
 * Once A Day Dynasty: the Orders family's config game plus the rules of the holdfasts.
 *
 * - **Holdfasts.** Twenty-two provinces are holdfasts: the fifteen a dynasty starts on (the places its seat's `start` lists, three
 *   each, its homes) and the seven neutral ones in NEUTRAL. Only the homes of seats that are taken are in play: an empty seat's
 *   provinces stay on the map, but nobody claims them. A seat stays taken when its dynasty drops out.
 * - **Claims.** After movement, whoever's banner stands on a holdfast claims it, and the claim holds until a rival's banner stands
 *   there. A dynasty with no claims stored yet claims its three homes.
 * - **The reckoning.** After the movement of every fourth turn a dynasty's banners are counted against its claims. With fewer
 *   banners it may raise the difference in the next turn; with more it must disband the extra in the next turn, and any it does
 *   not disband are removed in place-key order. Nothing is left to chance.
 * - **Raise and disband.** Both are extra orders, written by one of the dynasty's banners. `raise` names an empty home holdfast the
 *   dynasty still claims, in `to`, and puts a new banner on it. `disband` names nothing and removes the banner that carries it. The
 *   banner that carries either holds where it stands, so it may list places to fall back to like any other. Both are refused when
 *   the order is written if the reckoning left nothing owed, and a raise also if the home is lost or taken.
 * - **Score and win.** A dynasty scores one for each holdfast it claims, and the first to claim enough of the holdfasts in play
 *   takes the crown at once: more than three-fifths with two or three dynasties, more than half with four or five. That is 8
 *   with two, 10 with three, 10 with four and 12 with five (see crownAt()).
 *
 * A dynasty's own values are kept in its side's `state`: `claims` (the holdfasts it claims, sorted) and `owed` (`raise` and `disband`,
 * how many banners the last reckoning left it). Its seat comes from the side itself.
 */
final class DynastyRuleset extends ConfigOrdersRuleset
{
    public const UNIT = 'banner';
    public const RAISE = 'raise';
    public const DISBAND = 'disband';

    /** Banners are counted against claims after every fourth turn. */
    public const RECKON_EVERY = 4;

    /**
     * The crown goes to the first dynasty to claim more than a share of the holdfasts in play, [part, whole]: CROWN_SHARE while
     * fewer than CROWDED seats are taken, CROWN_SHARE_CROWDED from then on, since a crowded kingdom is claimed early and the rest
     * has to be won from rivals.
     */
    public const CROWN_SHARE = [3, 5];
    public const CROWN_SHARE_CROWDED = [1, 2];
    public const CROWDED = 4;

    /** The holdfasts that belong to nobody at the start, between the dynasties and at the middle of the kingdom. */
    public const NEUTRAL = ['marchgate', 'greenholme', 'cinderford', 'whitecairn', 'dunmere', 'crownfall', 'regents_stand'];

    // ------------------------------------------------------------------ the holdfasts

    /** @return array<string,list<string>> seat key => its home holdfasts, which are the places the seat starts on */
    public function homes(): array
    {
        $out = [];
        foreach ($this->sides()['seats'] as $seat => $def) {
            $out[$seat] = array_map('strval', array_keys($def['start']));
        }
        return $out;
    }

    /**
     * The holdfasts: the homes of each seat in turn, then the neutral ones. Given the round's dynasties, only the homes of the seats
     * they took are counted; without them, every seat's are.
     * @param ?list<SideState> $sides every dynasty of the round, whatever its status
     * @return list<string>
     */
    public function holdfasts(?array $sides = null): array
    {
        $homes = $this->homes();
        if ($sides !== null) {
            $taken = [];
            foreach ($sides as $side) {
                if ($side->seat !== null) {
                    $taken[$side->seat] = true;
                }
            }
            $homes = array_intersect_key($homes, $taken);
        }
        return [...array_merge([], ...array_values($homes)), ...self::NEUTRAL];
    }

    /**
     * How many holdfasts take the crown: the fewest that are more than the crown's share of those in play (CROWN_SHARE, or
     * CROWN_SHARE_CROWDED once CROWDED seats are taken). A seat stays taken when its dynasty drops out.
     * @param list<SideState> $sides every dynasty of the round, whatever its status
     */
    public function crownAt(array $sides): int
    {
        $seats = [];
        foreach ($sides as $side) {
            if ($side->seat !== null) {
                $seats[$side->seat] = true;
            }
        }
        [$part, $whole] = count($seats) >= self::CROWDED ? self::CROWN_SHARE_CROWDED : self::CROWN_SHARE;
        return intdiv(count($this->holdfasts($sides)) * $part, $whole) + 1;
    }

    /** Whether a turn is one after which banners are counted against claims. */
    public static function reckoningTurn(int $turn): bool
    {
        return $turn > 0 && $turn % self::RECKON_EVERY === 0;
    }

    /** Whether a turn is the one after a reckoning, in which the banners it left owed are raised or disbanded. */
    public static function owedTurn(int $turn): bool
    {
        return $turn > 1 && self::reckoningTurn($turn - 1);
    }

    /** @return list<string> the holdfasts a dynasty claims, sorted */
    public function claims(SideState $side): array
    {
        return $this->claimsOf($side->seat, $side->state);
    }

    /** @return array{raise:int, disband:int} how many banners the last reckoning left a dynasty to raise or to disband */
    public function owed(SideState $side): array
    {
        return $this->owedOf($side->state);
    }

    /**
     * The holdfasts a dynasty claims, read from its side's state (also what the computer players read, DynastyStrategy).
     * @param array<string,mixed> $state
     * @return list<string>
     */
    public function claimsOf(?string $seat, array $state): array
    {
        $claims = $state['claims'] ?? null;
        $out = is_array($claims) && array_is_list($claims) ? array_map('strval', $claims) : ($this->homes()[(string)$seat] ?? []);
        $out = array_values(array_unique($out));
        sort($out, SORT_STRING);
        return $out;
    }

    /**
     * How many banners a dynasty owes, read from its side's state (also what the computer players read, DynastyStrategy).
     * @param array<string,mixed> $state
     * @return array{raise:int, disband:int}
     */
    public function owedOf(array $state): array
    {
        $owed = is_array($state['owed'] ?? null) ? $state['owed'] : [];
        return ['raise' => max(0, (int)($owed['raise'] ?? 0)), 'disband' => max(0, (int)($owed['disband'] ?? 0))];
    }

    // ------------------------------------------------------------------ the hooks

    /**
     * Raise and disband as the writer can judge them. A raise names a home holdfast of the writer's own seat in `to`; a disband names
     * nothing; either may list places to fall back to, and either with anything else is a bad order. Neither is allowed unless the
     * last reckoning left banners owed, and a raise needs the home to be one the dynasty still claims. Whether the home is empty is
     * left to settle(), which looks after the banners have moved, so a raise may name a home that one of the dynasty's own banners is
     * leaving that turn; settle() also judges what the writer cannot see (a rival's banner on the home, or more orders than were owed),
     * and refuses with a reason in the report.
     */
    public function checkOrder(OrderDraft $order, BoardView $board): ?string
    {
        if ($order->at !== null || $order->from !== null || $order->extra !== []) {
            return 'bad_order';
        }
        $owed = $this->owedOf($board->state);
        if ($order->type === self::DISBAND) {
            return $order->to !== null ? 'bad_order' : ($owed['disband'] > 0 ? null : 'disband_nothing_owed');
        }
        if ($order->type !== self::RAISE) {
            return 'bad_order';
        }
        if ($order->to === null || !in_array($order->to, $this->homes()[(string)$board->seat] ?? [], true)) {
            return 'raise_not_home';
        }
        return match (true) {
            $owed['raise'] <= 0 => 'raise_nothing_owed',
            !in_array($order->to, $this->claimsOf($board->seat, $board->state), true) => 'raise_home_lost',
            default => null,
        };
    }

    /** What the turn did to the holdfasts: see holdings(). */
    public function settle(TurnOutcome $outcome, Board $board, Random $random, array $sides): SettleResult
    {
        $h = $this->holdings($sides, $outcome, $board);
        $states = [];
        foreach ($sides as $side) {
            if ($h['state'][$side->sideId] !== $side->state) {
                $states[$side->sideId] = $h['state'][$side->sideId];
            }
        }
        return new SettleResult($h['news'], $h['notes'], $states, $h['create'], $h['remove']);
    }

    /** One point for each holdfast the dynasty claims. */
    public function score(SideState $side): int
    {
        return count($this->claims($side));
    }

    /**
     * Who holds each holdfast, for the map and the computer players: the claims, which are public like the score. A dynasty that is out
     * holds nothing, and a holdfast nobody claims is left out.
     * @param list<SideState> $sides
     * @return array<string,int>
     */
    public function placeOwners(Board $board, array $sides): array
    {
        $held = [];
        foreach ($sides as $side) {
            if ($side->status === 'out') {
                continue;
            }
            foreach ($this->claims($side) as $place) {
                $held[$place] = $side->sideId;
            }
        }
        return $held;
    }

    /**
     * A dynasty is beaten once it has no banner on the board and claims no holdfast: banners are raised only on claimed homes, and
     * holdfasts are claimed only by banners, so nothing could ever bring it back. A side without a seat is left alone.
     */
    public function beaten(SideState $side, Board $board): bool
    {
        if ($side->seat === null || $this->claims($side) !== []) {
            return false;
        }
        foreach ($board->units as $unit) {
            if ($unit['side'] === $side->sideId) {
                return false;
            }
        }
        return true;
    }

    /**
     * The first dynasty to claim crownAt() holdfasts wins at once. A dynasty that is out of play cannot win; if two reached it in one
     * turn (not possible, since it is more than half), the one with more claims, then more banners, then the earlier side would.
     */
    public function roundEnd(array $sides, Board $board): ?RoundOutcome
    {
        $best = null;
        $crown = $this->crownAt($sides);
        foreach ($sides as $side) {
            $claims = count($this->claims($side));
            if ($side->status === 'out' || $claims < $crown) {
                continue;
            }
            if ($best === null || [$claims, $side->units, -$side->sideId] > [$best[0], $best[1], -$best[2]]) {
                $best = [$claims, $side->units, $side->sideId];
            }
        }
        return $best === null ? null : new RoundOutcome($best[2], 'crown_taken');
    }

    // ------------------------------------------------------------------ the settlement

    /**
     * What a turn does to the holdfasts, once the moves are made.
     *
     * 1. Claims: a banner standing on a holdfast claims it, and the holdfast leaves whoever claimed it before.
     * 2. In the turn after a reckoning, the disbands, the raises and what is still owed. Disbands come first, in unit order, each up
     *    to the number owed; whatever a dynasty owed to disband and did not, is removed from its banners in place-key order. Then the
     *    raises, in unit order, each up to the number owed, on homes that are empty once those banners are gone. What was owed is
     *    cleared. A raise does not need its banner to survive the turn, but a disband does, since the banner is what goes.
     * 3. In every fourth turn, the reckoning: banners against claims, the difference owed for the next turn.
     *
     * Nothing is asked of the engine that it would refuse: no banner is removed twice, and no banner is put on a place a banner still
     * holds after the removals.
     *
     * @param list<SideState> $sides every dynasty, with its `state` as it stood before the turn
     * @param Board $board the board after the moves
     * @return array{state:array<int,array<string,mixed>>, create:list<array{side:int, type:string, place:string}>, remove:list<int>,
     *     news:list<array{event:string, params:array<string,mixed>, public:bool, side:?int}>,
     *     notes:array<int,list<array{key:string, params:array<string,mixed>}>>}
     *     the state each side should now hold, the banners to put on the board, the banners (unit ids) to take off it, and the news
     *     and report notes, as SettleResult takes them
     */
    public function holdings(array $sides, TurnOutcome $outcome, Board $board): array
    {
        $byId = [];
        foreach ($sides as $side) {
            $byId[$side->sideId] = $side;
        }
        ksort($byId);
        $claims = [];
        $owed = [];
        foreach ($byId as $id => $side) {
            $claims[$id] = $this->claims($side);
            $owed[$id] = $this->owed($side);
        }
        $standing = [];
        $banners = [];
        foreach ($board->ids() as $unit) {
            $standing[$board->units[$unit]['place']] = $unit;
            $banners[$board->units[$unit]['side']][$board->units[$unit]['place']] = $unit;
        }
        $news = [];
        $notes = [];

        // 1. who claims what
        foreach ($this->holdfasts(array_values($byId)) as $place) {
            $side = isset($standing[$place]) ? $board->units[$standing[$place]]['side'] : null;
            if ($side === null || !isset($claims[$side]) || in_array($place, $claims[$side], true)) {
                continue;
            }
            $from = null;
            foreach ($claims as $other => $held) {
                if ($other !== $side && in_array($place, $held, true)) {
                    $claims[$other] = array_values(array_diff($held, [$place]));
                    $from = $other;
                }
            }
            $claims[$side][] = $place;
            $news[] = $from === null
                ? ['event' => 'holdfast_claimed', 'params' => ['name' => $byId[$side]->name, 'province' => $place], 'public' => true, 'side' => $side]
                : ['event' => 'holdfast_taken', 'params' => ['name' => $byId[$side]->name, 'other' => $byId[$from]->name, 'province' => $place],
                    'public' => true, 'side' => $side];
        }

        // 2. what the last reckoning left owed
        $create = [];
        $remove = [];
        if (self::owedTurn($outcome->turnNo)) {
            $left = $owed;
            $orders = array_values(array_filter($outcome->orders, static fn(array $o): bool => isset($byId[$o['side']])
                && in_array($o['type'], [self::RAISE, self::DISBAND], true)));
            usort($orders, static fn(array $a, array $b): int => $a['unit'] <=> $b['unit']);
            $refuse = function (array $order, string $reason) use (&$notes): void {
                $notes[$order['side']][] = ['key' => $order['type'] . '_refused', 'params' => ['reason' => $reason]];
            };

            // the banners that go: those disbanded by order, then the rest of what is owed in place-key order
            foreach ($orders as $order) {
                if ($order['type'] !== self::DISBAND) {
                    continue;
                }
                $side = $order['side'];
                $unit = $order['unit'];
                $reason = match (true) {
                    !isset($board->units[$unit]) || in_array($unit, $remove, true) => 'banner_gone',
                    $board->units[$unit]['side'] !== $side => 'not_your_banner',
                    $left[$side]['disband'] <= 0 => 'disband_nothing_owed',
                    default => null,
                };
                if ($reason === 'banner_gone') {
                    continue;   // the banner that carried it is gone: the order lapses, and whatever is owed is removed below
                }
                if ($reason !== null) {
                    $refuse($order, $reason);
                    continue;
                }
                $place = $board->units[$unit]['place'];
                $left[$side]['disband']--;
                $remove[] = $unit;
                unset($banners[$side][$place], $standing[$place]);
                $notes[$side][] = ['key' => 'banner_disbanded', 'params' => ['province' => $place]];
            }
            foreach ($byId as $id => $side) {
                $places = array_keys($banners[$id] ?? []);
                sort($places, SORT_STRING);
                foreach (array_slice($places, 0, $left[$id]['disband']) as $place) {
                    $remove[] = $banners[$id][$place];
                    unset($banners[$id][$place], $standing[$place]);
                    $notes[$id][] = ['key' => 'banner_removed', 'params' => ['province' => (string)$place]];
                }
            }

            // the banners that come, on homes that are empty now
            foreach ($orders as $order) {
                if ($order['type'] !== self::RAISE) {
                    continue;
                }
                $side = $order['side'];
                $to = $order['place'] ?? null;
                $carrier = $board->units[$order['unit']] ?? null;
                $reason = match (true) {
                    $carrier !== null && $carrier['side'] !== $side => 'not_your_banner',
                    $left[$side]['raise'] <= 0 => 'raise_nothing_owed',
                    $to === null || !in_array($to, $this->homes()[(string)$byId[$side]->seat] ?? [], true) => 'raise_not_home',
                    !in_array($to, $claims[$side], true) => 'raise_home_lost',
                    isset($standing[$to]) => 'raise_home_taken',
                    default => null,
                };
                if ($reason !== null) {
                    $refuse($order, $reason);
                    continue;
                }
                $left[$side]['raise']--;
                $create[] = ['side' => $side, 'type' => self::UNIT, 'place' => (string)$to];
                $standing[(string)$to] = -1;
                $notes[$side][] = ['key' => 'banner_raised', 'params' => ['province' => (string)$to]];
            }
            foreach ($byId as $id => $side) {
                $owed[$id] = ['raise' => 0, 'disband' => 0];
            }
        }

        // 3. the reckoning
        if (self::reckoningTurn($outcome->turnNo)) {
            foreach ($byId as $id => $side) {
                $banner = count($banners[$id] ?? []) + count(array_filter($create, static fn(array $c): bool => $c['side'] === $id));
                $gap = count($claims[$id]) - $banner;
                $owed[$id] = ['raise' => max(0, $gap), 'disband' => max(0, -$gap)];
                if ($gap !== 0) {
                    $notes[$id][] = ['key' => $gap > 0 ? 'reckoning_raise' : 'reckoning_disband',
                        'params' => ['count' => abs($gap), 'claims' => count($claims[$id]), 'banners' => $banner]];
                }
            }
        }

        $state = [];
        foreach ($byId as $id => $side) {
            sort($claims[$id], SORT_STRING);
            $state[$id] = ['claims' => $claims[$id], 'owed' => $owed[$id]] + $side->state;
        }
        $remove = array_values(array_unique($remove));
        sort($remove);
        ksort($notes);
        return ['state' => $state, 'create' => $create, 'remove' => $remove, 'news' => $news, 'notes' => $notes];
    }
}
