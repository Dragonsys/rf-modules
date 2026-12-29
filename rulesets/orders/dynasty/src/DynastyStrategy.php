<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Dynasty;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Orders\Computer\OrdersStrategy;
use RealmForge\Orders\Rulesets\OrdersRulesetInterface;

/**
 * How Dynasty's computer players play (config `computer.strategy`). They play as the engine's built-in Orders strategy does, and in the
 * turn after a reckoning that left banners owed they also write what the reckoning asks for, which the built-in cannot aim:
 *
 * - **Raise.** For each banner owed, a banner the built-in would only hold with carries a `raise` onto an empty home holdfast the dynasty
 *   still claims. The carrier is the one least needed where it stands: off a holdfast the dynasty claims if it can be, then the one with
 *   the fewest rival banners next to it.
 * - **Disband.** For each banner owed the other way, the same kind of banner carries a `disband`. A dynasty that disbands nothing loses
 *   the extra banners in place-key order anyway, so choosing them itself keeps the ones that guard its holdfasts.
 *
 * Each order keeps the fall-back list the built-in gave the banner, since a banner carrying a raise or a disband still holds where it
 * stands. It reads only what the side is shown and its own state (`ComputerContext::$extra`, its claims and what it owes).
 */
final class DynastyStrategy implements ComputerStrategy
{
    private OrdersStrategy $inner;

    public function __construct(private OrdersRulesetInterface $ruleset)
    {
        $this->inner = new OrdersStrategy($ruleset);
    }

    public function decide(ComputerContext $c): array
    {
        $moves = $this->inner->decide($c);
        $side = $c->view['side'] ?? null;
        if ($moves === [] || !is_array($side) || empty($c->view['turn']['orders_open']) || !$this->ruleset instanceof DynastyRuleset) {
            return $moves;
        }
        $seat = isset($side['seat']) ? (string)$side['seat'] : null;
        $owed = $this->ruleset->owedOf($c->extra);
        if ($owed['raise'] <= 0 && $owed['disband'] <= 0) {
            return $moves;
        }
        $claims = $this->ruleset->claimsOf($seat, $c->extra);
        $places = is_array($c->view['map']['places'] ?? null) ? $c->view['map']['places'] : [];
        $adjacent = is_array($c->view['map']['adjacent'] ?? null) ? $c->view['map']['adjacent'] : [];

        $placeOf = [];
        foreach ($side['units'] ?? [] as $u) {
            $placeOf[(int)$u['unit_id']] = (string)$u['place'];
        }
        // what the side has already written this turn, and where its banners are going
        $written = [DynastyRuleset::RAISE => 0, DynastyRuleset::DISBAND => 0];
        $going = [];
        foreach ($side['orders'] ?? [] as $o) {
            $type = (string)($o['type'] ?? '');
            if (isset($written[$type])) {
                $written[$type]++;
            }
            if (($type === 'move' || $type === DynastyRuleset::RAISE) && isset($o['to'])) {
                $going[(string)$o['to']] = true;
            }
        }
        // the banners this call would only hold with are free to carry an order of the reckoning
        $holds = [];
        foreach ($moves as $i => $m) {
            if ($m->action !== 'set_order') {
                continue;
            }
            $type = (string)($m->params['type'] ?? '');
            if ($type === 'hold') {
                $holds[(int)$m->params['unit']] = $i;
            } elseif ($type === 'move' && isset($m->params['to'])) {
                $going[(string)$m->params['to']] = true;
            }
        }
        $rivalsNear = static function (string $place) use ($places, $adjacent): int {
            $n = 0;
            foreach ($adjacent[$place] ?? [] as $near) {
                foreach ($places[$near]['units'] ?? [] as $u) {
                    $n += empty($u['mine']) ? 1 : 0;
                }
            }
            return $n;
        };
        $free = array_keys($holds);
        usort($free, static fn(int $a, int $b): int => [in_array($placeOf[$a] ?? '', $claims, true), $rivalsNear($placeOf[$a] ?? ''), $a]
            <=> [in_array($placeOf[$b] ?? '', $claims, true), $rivalsNear($placeOf[$b] ?? ''), $b]);

        $carry = function (int $unit, string $type, ?string $to, string $note) use (&$moves, $holds): void {
            $i = $holds[$unit];
            $params = ['unit' => $unit, 'type' => $type] + ($to !== null ? ['to' => $to] : []);
            if (!empty($moves[$i]->params['retreat'])) {
                $params['retreat'] = $moves[$i]->params['retreat'];
            }
            $moves[$i] = new ComputerMove('set_order', $params, $note);
        };

        $raise = $owed['raise'] - $written[DynastyRuleset::RAISE];
        if ($raise > 0) {
            foreach ($this->ruleset->homes()[(string)$seat] ?? [] as $home) {
                if ($raise <= 0 || $free === []) {
                    break;
                }
                if (!in_array($home, $claims, true) || !empty($places[$home]['units']) || isset($going[$home])) {
                    continue;
                }
                $carry(array_shift($free), DynastyRuleset::RAISE, $home, "raise a banner on $home");
                $going[$home] = true;
                $raise--;
            }
        }
        $disband = $owed['disband'] - $written[DynastyRuleset::DISBAND];
        while ($disband > 0 && $free !== []) {
            $carry(array_shift($free), DynastyRuleset::DISBAND, null, 'disband a banner');
            $disband--;
        }
        return array_values($moves);
    }
}
