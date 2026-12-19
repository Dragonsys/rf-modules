<?php

declare(strict_types=1);

/**
 * Known dice for the package checks (tests/<family>/<key>.php require this after check.php): each roll a ruleset asks
 * for is the next number given, and must lie in the range it asked for.
 */
final class Dice implements \RealmForge\Core\Random
{
    /** @param list<int|float> $values */
    public function __construct(private array $values) {}

    public function between(float $min, float $max): float
    {
        if ($this->values === []) {
            throw new LogicException("The dice ran out: a roll from $min to $max was asked for");
        }
        $v = array_shift($this->values);
        if ($v < $min - 1e-9 || $v > $max + 1e-9) {
            throw new LogicException("A roll of $v was given for a range of $min to $max");
        }
        return (float)$v;
    }

    public function left(): int
    {
        return count($this->values);
    }
}
