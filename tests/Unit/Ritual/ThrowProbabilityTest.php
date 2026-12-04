<?php

// Spec: .kiro/specs/moon-block-throw/requirements.md — THROW-REQ-009, THROW-REQ-010

use App\Domain\Random\SecureRandomSource;
use App\Domain\Ritual\BlockFace;
use App\Domain\Ritual\MoonBlocks;
use App\Domain\Ritual\ThrowOutcome;
use Tests\Support\Statistics;

it('THROW-REQ-009: the exact probabilities over all 400 x 400 rolls', function () {
    $counts = array_fill_keys(array_column(ThrowOutcome::cases(), 'value'), 0);
    $faces = array_map(fn (int $roll) => BlockFace::fromRoll($roll), range(0, 399));

    foreach ($faces as $left) {
        foreach ($faces as $right) {
            $counts[ThrowOutcome::classify($left, $right)->value]++;
        }
    }

    expect($counts)->toBe(['sheng' => 79_202, 'xiao' => 39_601, 'yin' => 39_601, 'li' => 1_596])
        ->and(array_sum($counts))->toBe(160_000)
        ->and($counts['sheng'] / 160_000)->toBe(0.4950125)
        ->and($counts['li'] / 160_000)->toBe(0.009975);
});

it('THROW-REQ-010: 100,000 production throws match the exact distribution (chi-square, alpha 1e-6)', function () {
    $throws = 100_000;
    $blocks = new MoonBlocks(new SecureRandomSource);
    $observed = ['sheng' => 0, 'xiao' => 0, 'yin' => 0, 'li' => 0];

    for ($i = 0; $i < $throws; $i++) {
        $observed[$blocks->throw()->outcome->value]++;
    }

    $expected = array_map(fn (int $n) => $n / 160_000 * $throws, ['sheng' => 79_202, 'xiao' => 39_601, 'yin' => 39_601, 'li' => 1_596]);

    expect(Statistics::chiSquare(array_values($observed), array_values($expected)))
        ->toBeLessThan(Statistics::chiSquareCritical(3, 1e-6));
});
