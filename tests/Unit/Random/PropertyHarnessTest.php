<?php

// Spec: .kiro/specs/rng-engine/requirements.md — the PBT harness itself

use Tests\Support\Property;
use Tests\Support\PropertyFailed;
use Tests\Support\SeededRandomSource;

afterEach(fn () => putenv('PBT_SEED'));

it('RNG-REQ-009: reports seed, run and input when a property fails', function () {
    putenv('PBT_SEED=42');

    try {
        Property::forAll(fn (SeededRandomSource $rng) => [$rng->int(0, 100)], fn (int $n) => $n < 50);
        $this->fail('the property should have failed');
    } catch (PropertyFailed $e) {
        expect($e->getMessage())
            ->toContain('with seed 42')
            ->toMatch('/on run \d+/')
            ->toContain('Input: ')
            ->toContain('PBT_SEED=42');
    }
});

it('RNG-REQ-009: treats an exception inside the property as a failure', function () {
    putenv('PBT_SEED=7');

    expect(fn () => Property::forAll(fn () => [1], fn () => throw new LogicException('boom')))
        ->toThrow(PropertyFailed::class, 'boom');
});

it('RNG-REQ-009: replays the same inputs with the same PBT_SEED', function () {
    $collect = function (): array {
        $inputs = [];
        Property::forAll(function (SeededRandomSource $rng) use (&$inputs) {
            return $inputs[] = [$rng->int(0, 1_000_000)];
        }, fn () => true, runs: 25);

        return $inputs;
    };

    putenv('PBT_SEED=123456');
    $first = $collect();
    $second = $collect();
    putenv('PBT_SEED=654321');
    $other = $collect();

    expect($first)->toBe($second)
        ->and($first)->not->toBe($other);
});

it('RNG-REQ-009: returns the seed it used', function () {
    putenv('PBT_SEED=99');

    expect(Property::forAll(fn () => [1], fn () => true, runs: 1))->toBe(99);
});
