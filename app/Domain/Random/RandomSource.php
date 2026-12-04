<?php

namespace App\Domain\Random;

/**
 * The only source of randomness in the application (RNG-REQ-001).
 *
 * Every draw and throw goes through this interface, so production uses a
 * CSPRNG and tests can inject a seeded engine.
 */
interface RandomSource
{
    /**
     * A uniformly distributed integer from $min to $max, both included.
     *
     * @throws \InvalidArgumentException when $min is greater than $max
     */
    public function int(int $min, int $max): int;
}
