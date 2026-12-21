<?php

declare(strict_types=1);

namespace RealmForge\Rulesets\Glassfalcon;

use RealmForge\Core\ComputerContext;
use RealmForge\Core\ComputerMove;
use RealmForge\Core\ComputerStrategy;
use RealmForge\Engine\Computer\EmpireStrategy;
use RealmForge\Rulesets\RulesetInterface;

/**
 * How a computer ruler plays (RealmForge 0.6, docs/RULESETS.md#computer-players): the engine's own strategy, which reads
 * everything it needs from the config, with one thing it cannot do added. Only the engine's computer players load this class;
 * an older engine never asks for it.
 *
 * Attacks need a declared war (`diplomacy.require_war`), which the engine's strategy never declares, so a computer ruler's
 * attacks would all be refused. The ruler declares war on the one it is about to attack (a war already declared is refused
 * for nothing).
 */
final class FalconStrategy implements ComputerStrategy
{
    private EmpireStrategy $base;

    public function __construct(RulesetInterface $ruleset)
    {
        $this->base = new EmpireStrategy($ruleset);
    }

    public function decide(ComputerContext $c): array
    {
        $moves = [];
        foreach ($this->base->decide($c) as $move) {
            if ($move->action === 'attack' && $c->has('declare_war')) {
                $war = new ComputerMove('declare_war', ['target' => (int)$move->params['target']], 'declares war');
                if (!$c->wasRefused($war)) {
                    $moves[] = $war;
                }
            }
            $moves[] = $move;
        }
        return $moves;
    }
}
