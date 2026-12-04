<?php

// Spec: .kiro/specs/rng-engine/requirements.md

use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

function sequence(SeededRandomSource $source, int $length = 50): array
{
    return array_map(fn () => $source->int(0, 1_000_000), range(1, $length));
}

it('RNG-REQ-005: produces the same sequence for the same seed', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [$rng->int(0, PHP_INT_MAX)],
        fn (int $seed) => sequence(new SeededRandomSource($seed)) === sequence(new SeededRandomSource($seed)),
        runs: 100,
    );
});

it('RNG-REQ-005: produces different sequences for different seeds', function () {
    $sequences = array_map(fn (int $seed) => serialize(sequence(new SeededRandomSource($seed), 10)), range(1, 200));

    expect(array_unique($sequences))->toHaveCount(200);
});
