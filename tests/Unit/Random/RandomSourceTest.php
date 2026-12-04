<?php

// Spec: .kiro/specs/rng-engine/requirements.md

use App\Domain\Random\RandomSource;
use App\Domain\Random\SecureRandomSource;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

/** An arbitrary bound pair min <= max anywhere in the 32-bit range, biased towards small and equal ranges. */
function boundsPair(SeededRandomSource $rng): array
{
    $a = match ($rng->int(0, 3)) {
        0 => $rng->int(-10, 10),
        1 => $rng->int(-1000, 1000),
        default => $rng->int(-2 ** 31, 2 ** 31 - 1),
    };
    $width = match ($rng->int(0, 3)) {
        0 => 0,
        1 => $rng->int(1, 5),
        2 => $rng->int(0, 400),
        default => $rng->int(0, 2 ** 31 - 1),
    };

    return [$a, min($a + $width, 2 ** 31 - 1)];
}

dataset('engines', [
    'secure (production)' => fn () => new SecureRandomSource,
    'seeded (tests)' => fn () => new SeededRandomSource(20261204),
]);

it('RNG-REQ-001/003: returns a value within [min, max] for any bounds', function (RandomSource $source) {
    Property::forAll(
        fn (SeededRandomSource $rng) => boundsPair($rng),
        function (int $min, int $max) use ($source) {
            $value = $source->int($min, $max);

            return $value >= $min && $value <= $max;
        },
        runs: 500,
    );
})->with('engines');

it('RNG-REQ-001: returns the only possible value when min equals max', function (RandomSource $source) {
    Property::forAll(
        fn (SeededRandomSource $rng) => [$rng->int(-2 ** 31, 2 ** 31 - 1)],
        fn (int $n) => $source->int($n, $n) === $n,
    );
})->with('engines');

it('RNG-REQ-001: reaches both ends of a small range', function (RandomSource $source) {
    $seen = [];
    for ($i = 0; $i < 2000; $i++) {
        $seen[$source->int(1, 4)] = true;
    }
    ksort($seen);

    expect(array_keys($seen))->toBe([1, 2, 3, 4]);
})->with('engines');

it('RNG-REQ-004: throws InvalidArgumentException when min is greater than max', function (RandomSource $source) {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $max = $rng->int(-2 ** 31, 2 ** 31 - 2);

            return [$rng->int($max + 1, min($max + 1000, 2 ** 31 - 1)), $max];
        },
        function (int $min, int $max) use ($source) {
            try {
                $source->int($min, $max);
            } catch (InvalidArgumentException) {
                return true;
            }

            return false;
        },
    );
})->with('engines');
