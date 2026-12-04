<?php

// Spec: .kiro/specs/stick-draw/requirements.md

use App\Domain\Random\SecureRandomSource;
use App\Domain\Ritual\Stick;
use App\Domain\Ritual\StickDraw;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;
use Tests\Support\Statistics;

it('DRAW-REQ-001: draws once from RandomSource over 1..60', function () {
    $source = new RecordingRandomSource(script: [27]);

    $stick = (new StickDraw($source))->draw();

    expect($source->calls)->toBe([[1, 60]])
        ->and($stick->number)->toBe(27)
        ->and($stick->label())->toBe('第二十七首');
});

it('DRAW-REQ-002: always draws a stick between 1 and 60', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [(new StickDraw($rng))->draw()],
        fn (Stick $stick) => $stick->number >= 1 && $stick->number <= 60,
        runs: 1000,
    );
});

it('DRAW-REQ-003: 120,000 production draws are uniform over the 60 sticks (chi-square, alpha 1e-6)', function () {
    $draws = 120_000;
    $counts = array_fill(1, 60, 0);
    $draw = new StickDraw(new SecureRandomSource);

    for ($i = 0; $i < $draws; $i++) {
        $counts[$draw->draw()->number]++;
    }

    expect(Statistics::chiSquare(array_values($counts), array_fill(0, 60, $draws / 60)))
        ->toBeLessThan(Statistics::chiSquareCritical(59, 1e-6));
});
