<?php

// Spec: .kiro/specs/rng-engine/requirements.md — RNG-REQ-008

use App\Domain\Random\SecureRandomSource;
use Tests\Support\Statistics;

it('RNG-REQ-008: the production engine is uniform over 0..9 (chi-square, alpha 1e-6)', function () {
    $draws = 100_000;
    $counts = array_fill(0, 10, 0);
    $source = new SecureRandomSource;

    for ($i = 0; $i < $draws; $i++) {
        $counts[$source->int(0, 9)]++;
    }

    $chi2 = Statistics::chiSquare($counts, array_fill(0, 10, $draws / 10));
    $critical = Statistics::chiSquareCritical(9, 1e-6);

    expect($critical)->toBeGreaterThan(40)->toBeLessThan(50)
        ->and($chi2)->toBeLessThan($critical);
});

it('RNG-REQ-008: the chi-square helper matches textbook critical values', function () {
    // Standard table values: df 9 at 0.05 = 16.919, at 0.001 = 27.877; df 1 at 0.05 = 3.841.
    expect(Statistics::chiSquareCritical(9, 0.05))->toEqualWithDelta(16.919, 0.01)
        ->and(Statistics::chiSquareCritical(9, 0.001))->toEqualWithDelta(27.877, 0.01)
        ->and(Statistics::chiSquareCritical(1, 0.05))->toEqualWithDelta(3.841, 0.01);
});

it('RNG-REQ-008: the chi-square check rejects a biased source', function () {
    $counts = array_fill(0, 10, 10_000);
    $counts[0] = 10_600; // 6% too often: chi-square = 2 * 600² / 10000 = 72
    $counts[9] = 9_400;

    expect(Statistics::chiSquare($counts, array_fill(0, 10, 10_000)))
        ->toBeGreaterThan(Statistics::chiSquareCritical(9, 1e-6));
});
