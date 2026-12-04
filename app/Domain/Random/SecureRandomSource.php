<?php

namespace App\Domain\Random;

use InvalidArgumentException;
use Random\Engine\Secure;
use Random\Randomizer;

/**
 * Production randomness: PHP's CSPRNG (RNG-REQ-002).
 */
final class SecureRandomSource implements RandomSource
{
    private readonly Randomizer $randomizer;

    public function __construct()
    {
        $this->randomizer = new Randomizer(new Secure);
    }

    public function int(int $min, int $max): int
    {
        if ($min > $max) {
            throw new InvalidArgumentException("Minimum {$min} is greater than maximum {$max}.");
        }

        return $this->randomizer->getInt($min, $max);
    }
}
