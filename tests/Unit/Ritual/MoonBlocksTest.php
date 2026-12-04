<?php

// Spec: .kiro/specs/moon-block-throw/requirements.md

use App\Domain\Ritual\BlockFace;
use App\Domain\Ritual\BlockThrow;
use App\Domain\Ritual\MoonBlocks;
use App\Domain\Ritual\ThrowOutcome;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

it('THROW-REQ-001: maps every roll 0..399 to the 199 : 199 : 2 faces', function () {
    $counts = ['flat' => 0, 'round' => 0, 'standing' => 0];
    foreach (range(0, 399) as $roll) {
        $counts[BlockFace::fromRoll($roll)->value]++;
    }

    expect($counts)->toBe(['flat' => 199, 'round' => 199, 'standing' => 2])
        ->and(BlockFace::fromRoll(198))->toBe(BlockFace::Flat)
        ->and(BlockFace::fromRoll(199))->toBe(BlockFace::Round)
        ->and(BlockFace::fromRoll(397))->toBe(BlockFace::Round)
        ->and(BlockFace::fromRoll(398))->toBe(BlockFace::Standing);
});

it('THROW-REQ-001: rejects rolls outside 0..399', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [$rng->int(0, 1) === 0 ? $rng->int(-10_000, -1) : $rng->int(400, 10_000)],
        function (int $roll) {
            try {
                BlockFace::fromRoll($roll);
            } catch (InvalidArgumentException) {
                return true;
            }

            return false;
        },
    );
});

it('THROW-REQ-002: draws exactly twice from RandomSource, 0..399 each', function () {
    $source = new RecordingRandomSource(script: [10, 250]);

    $throw = (new MoonBlocks($source))->throw();

    expect($source->calls)->toBe([[0, 399], [0, 399]])
        ->and($throw->left)->toBe(BlockFace::Flat)
        ->and($throw->right)->toBe(BlockFace::Round)
        ->and($throw->outcome)->toBe(ThrowOutcome::Sheng);
});

it('THROW-REQ-008: every throw reports both faces and the outcome they imply', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [(new MoonBlocks($rng))->throw()],
        fn (BlockThrow $throw) => $throw->outcome === ThrowOutcome::classify($throw->left, $throw->right)
            && $throw->toArray() === ['left' => $throw->left->value, 'right' => $throw->right->value, 'outcome' => $throw->outcome->value],
        runs: 1000,
    );
});
