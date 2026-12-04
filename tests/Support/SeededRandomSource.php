<?php

namespace Tests\Support;

use App\Domain\Random\RandomSource;
use InvalidArgumentException;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Deterministic randomness for tests only (RNG-REQ-005, RNG-REQ-006).
 * It lives under tests/ so production code cannot use a predictable engine.
 */
final class SeededRandomSource implements RandomSource
{
    private readonly Randomizer $randomizer;

    public function __construct(public readonly int $seed)
    {
        $this->randomizer = new Randomizer(new Xoshiro256StarStar($seed));
    }

    public function int(int $min, int $max): int
    {
        if ($min > $max) {
            throw new InvalidArgumentException("Minimum {$min} is greater than maximum {$max}.");
        }

        return $this->randomizer->getInt($min, $max);
    }
}
