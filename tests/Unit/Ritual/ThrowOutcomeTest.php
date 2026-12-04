<?php

// Spec: .kiro/specs/moon-block-throw/requirements.md

use App\Domain\Ritual\BlockFace;
use App\Domain\Ritual\ThrowOutcome;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

it('THROW-REQ-003/004/005: classifies all nine face combinations', function (BlockFace $left, BlockFace $right, ThrowOutcome $expected) {
    expect(ThrowOutcome::classify($left, $right))->toBe($expected);
})->with([
    'flat + round' => [BlockFace::Flat, BlockFace::Round, ThrowOutcome::Sheng],
    'round + flat' => [BlockFace::Round, BlockFace::Flat, ThrowOutcome::Sheng],
    'flat + flat' => [BlockFace::Flat, BlockFace::Flat, ThrowOutcome::Xiao],
    'round + round' => [BlockFace::Round, BlockFace::Round, ThrowOutcome::Yin],
    'standing + flat' => [BlockFace::Standing, BlockFace::Flat, ThrowOutcome::Li],
    'flat + standing' => [BlockFace::Flat, BlockFace::Standing, ThrowOutcome::Li],
    'standing + round' => [BlockFace::Standing, BlockFace::Round, ThrowOutcome::Li],
    'round + standing' => [BlockFace::Round, BlockFace::Standing, ThrowOutcome::Li],
    'standing + standing' => [BlockFace::Standing, BlockFace::Standing, ThrowOutcome::Li],
]);

it('THROW-REQ-006: gives exactly one outcome for any pair, regardless of order', function () {
    $faces = BlockFace::cases();

    Property::forAll(
        fn (SeededRandomSource $rng) => [$faces[$rng->int(0, 2)], $faces[$rng->int(0, 2)]],
        fn (BlockFace $a, BlockFace $b) => ThrowOutcome::classify($a, $b) === ThrowOutcome::classify($b, $a)
            && in_array(ThrowOutcome::classify($a, $b), ThrowOutcome::cases(), true),
    );
});

it('THROW-REQ-007: only sheng succeeds and only li keeps the attempt', function () {
    expect(array_map(fn (ThrowOutcome $o) => $o->isSuccess(), ThrowOutcome::cases()))->toBe([true, false, false, false])
        ->and(array_map(fn (ThrowOutcome $o) => $o->consumesAttempt(), ThrowOutcome::cases()))->toBe([true, true, true, false]);
});
