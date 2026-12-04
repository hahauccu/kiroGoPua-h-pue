<?php

// Spec: .kiro/specs/block-toss-animation/requirements.md
// Pure modules run in Node through tests/js/harness.mjs; Pest generates inputs and checks the results.
// moonBlocks.js runs in Node too, on a stage without a renderer (real tweens, frames stepped by hand).

use App\Domain\Ritual\BlockFace;
use App\Domain\Ritual\ThrowOutcome;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const TOSS_PROBES = 'tests/js/toss-probes.mjs';

/** A `throw` exactly as POST /ritual/throw returns it, with the outcome from the server's own rule. */
function serverThrow(BlockFace $left, BlockFace $right): array
{
    return ['left' => $left->value, 'right' => $right->value, 'outcome' => ThrowOutcome::classify($left, $right)->value];
}

/** One of the 3 × 3 legal throws, picked by the seeded generator. */
function anyThrow(SeededRandomSource $rng): array
{
    $faces = BlockFace::cases();

    return serverThrow($faces[$rng->int(0, 2)], $faces[$rng->int(0, 2)]);
}

/** @return list<array{left: string, right: string, outcome: string}> */
function allThrows(): array
{
    $throws = [];
    foreach (BlockFace::cases() as $left) {
        foreach (BlockFace::cases() as $right) {
            $throws[] = serverThrow($left, $right);
        }
    }

    return $throws;
}

it('TOSS-REQ-001: only the server throw is played, and each block lands on the face the server gave it', function () {
    $valid = array_map(fn (array $t) => ['throw' => $t, 'seq' => 0], allThrows());
    $invalid = [
        ['throw' => ['left' => 'flat', 'right' => 'flat', 'outcome' => 'sheng'], 'seq' => 0], // outcome does not match
        ['throw' => ['left' => 'standing', 'right' => 'round', 'outcome' => 'yin'], 'seq' => 0],
        ['throw' => ['left' => 'round', 'right' => 'flat', 'outcome' => 'li'], 'seq' => 0],
        ['throw' => ['left' => 'up', 'right' => 'flat', 'outcome' => 'sheng'], 'seq' => 0], // unknown face
        ['throw' => ['left' => 'Flat', 'right' => 'round', 'outcome' => 'sheng'], 'seq' => 0],
        ['throw' => ['left' => 'flat', 'right' => 'round', 'outcome' => 'ok'], 'seq' => 0], // unknown outcome
        ['throw' => ['left' => 'flat', 'right' => 'round'], 'seq' => 0], // missing field
        ['throw' => ['right' => 'round', 'outcome' => 'sheng'], 'seq' => 0],
        ['throw' => null, 'seq' => 0],
        ['throw' => 'sheng', 'seq' => 0],
    ];

    $got = runJs(TOSS_PROBES, 'validity', [[...$valid, ...$invalid]]);
    expect(array_column($got, 'valid'))->toBe([...array_fill(0, 9, true), ...array_fill(0, 10, false)])
        ->and(array_column($got, 'planned'))->toBe([...array_fill(0, 9, true), ...array_fill(0, 10, false)]);

    foreach (runJs(TOSS_PROBES, 'finals', [$valid]) as $k => [$left, $right]) {
        expect($left['shown'])->toBe($valid[$k]['throw']['left'])
            ->and($right['shown'])->toBe($valid[$k]['throw']['right']);
    }

    // The mesh rejects a bad throw before anything moves, and reports what the meshes show.
    $run = runJs(TOSS_PROBES, 'lifecycle', [['throws' => allThrows(), 'reduced' => true, 'dt' => 1 / 60]]);
    expect($run['rejected']['invalid'])->toBeTrue()
        ->and($run['unchangedAfterInvalid'])->toBeTrue();
    foreach ($run['plays'] as $k => $play) {
        $t = allThrows()[$k];
        expect($play['result'])->toBe(['left' => $t['left'], 'right' => $t['right'], 'shown' => ['left' => $t['left'], 'right' => $t['right']]])
            ->and($play['matchesPlan'])->toBeTrue();
    }
});

it('TOSS-REQ-002: the front end reads a pair of blocks exactly like ThrowOutcome::classify() and uses the BlockFace names', function () {
    $got = runJs(TOSS_PROBES, 'classify');

    expect($got['faces'])->toBe(array_map(fn (BlockFace $f) => $f->value, BlockFace::cases()))
        ->and($got['outcomes'])->toBe(array_map(fn (ThrowOutcome $o) => $o->value, ThrowOutcome::cases()))
        ->and($got['table'])->toHaveCount(9);
    foreach ($got['table'] as $row) {
        expect($row['outcome'])->toBe(ThrowOutcome::classify(BlockFace::from($row['left']), BlockFace::from($row['right']))->value);
    }

    $mat = runJs(TOSS_PROBES, 'mat');
    expect($mat['mat']['center'])->toBe($mat['set']['position'])
        ->and($mat['mat']['radius'])->toBe($mat['set']['radius'])
        ->and($mat['mat']['y'])->toBe($mat['set']['position'][1]);
});

it('TOSS-REQ-003, TOSS-REQ-004: the last frame shows the server faces, inside the mat, apart and resting on it', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $cases[] = ['throw' => anyThrow($rng), 'seq' => $rng->int(0, 10_000)];
            }

            return [$cases];
        },
        function (array $cases) {
            foreach (runJs(TOSS_PROBES, 'finals', [$cases]) as $k => [$left, $right]) {
                $t = $cases[$k]['throw'];
                foreach ([[$left, $t['left']], [$right, $t['right']]] as [$block, $face]) {
                    match ($face) {
                        'round' => expect($block['domeY'])->toBeGreaterThanOrEqual(0.99),
                        'flat' => expect($block['domeY'])->toBeLessThanOrEqual(-0.99),
                        'standing' => expect(abs($block['domeY']))->toBeLessThanOrEqual(0.05),
                    };
                    expect($block['shown'])->toBe($face)
                        ->and($block['matDistance'] + 0.62)->toBeLessThanOrEqual(1.85)
                        ->and($block['clearance'])->toBeGreaterThanOrEqual(-0.005)
                        ->and($block['clearance'])->toBeLessThanOrEqual(0.015);
                }
                $apart = hypot($left['pos'][0] - $right['pos'][0], $left['pos'][2] - $right['pos'][2]);
                expect($left['pos'][0])->toBeLessThanOrEqual(-0.6)
                    ->and($right['pos'][0])->toBeGreaterThanOrEqual(0.6)
                    ->and($apart)->toBeGreaterThanOrEqual(1.3);
            }
        },
        runs: 15,
    );
});

it('TOSS-REQ-005: every frame is repeatable, finite, a unit rotation and never below the mat', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $progress = [];
                for ($k = 0, $n = $rng->int(1, 200); $k < $n; $k++) {
                    // Endpoints and the take-off/landing boundary come up often enough to matter.
                    $progress[] = match ($rng->int(0, 9)) {
                        0 => 0.0,
                        1 => 1.0,
                        2 => 0.62,
                        default => $rng->int(0, 1_000_000) / 1_000_000,
                    };
                }
                $cases[] = ['throw' => anyThrow($rng), 'seq' => $rng->int(0, 10_000), 'progress' => $progress];
            }

            return [$cases];
        },
        function (array $cases) {
            foreach (runJs(TOSS_PROBES, 'flights', [$cases]) as $run) {
                expect($run['deterministic'])->toBeTrue()
                    ->and($run['finite'])->toBeTrue()
                    ->and($run['maxNormError'])->toBeLessThanOrEqual(1e-6)
                    ->and($run['minClearance'])->toBeGreaterThanOrEqual(-0.005);
            }
        },
        runs: 15,
    );
});

it('TOSS-REQ-006: the blocks go high, turn 3 or 4 times and stay on screen at 16:9 and 9:16', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $cases[] = ['throw' => anyThrow($rng), 'seq' => $rng->int(0, 10_000)];
            }

            return [$cases];
        },
        function (array $cases) {
            foreach (runJs(TOSS_PROBES, 'projections', [$cases]) as $blocks) {
                foreach ($blocks as $block) {
                    expect($block['apex'])->toBeGreaterThanOrEqual(2.3)
                        ->and($block['apex'])->toBeLessThanOrEqual(2.7)
                        ->and($block['turns'])->toBeIn([3, 4])
                        ->and($block['maxY'])->toBeGreaterThanOrEqual(2.2)
                        ->and($block['maxY'])->toBeLessThanOrEqual($block['apex'] + 1e-9)
                        ->and(max($block['maxNdc']))->toBeLessThanOrEqual(0.9);
                }
            }
        },
        runs: 15,
    );
});

it('TOSS-REQ-007: the same result thrown again lands somewhere else, and the toss number must be a non-negative integer', function () {
    $variety = runJs(TOSS_PROBES, 'variety');
    expect($variety)->toHaveCount(9);
    foreach ($variety as $row) {
        expect($row['closest'])->toBeGreaterThan(1e-6, "{$row['left']} + {$row['right']}");
    }

    $sheng = serverThrow(BlockFace::Flat, BlockFace::Round);
    $seqs = [0, 1, 10_000, -1, 1.5, '3', null, 'x', true];
    $got = runJs(TOSS_PROBES, 'validity', [array_map(fn ($seq) => ['throw' => $sheng, 'seq' => $seq], $seqs)]);
    expect(array_column($got, 'planned'))->toBe([true, true, true, false, false, false, false, false, false]);
});

it('TOSS-REQ-008: every outcome takes the same time, and reduced motion jumps to the end without bobbing', function () {
    $timeline = runJs(TOSS_PROBES, 'timeline');
    expect($timeline['timeline']['toss'])->toBe(2.5)
        ->and($timeline['timeline']['rightDelay'])->toBe(0.07)
        ->and($timeline['hover']['reduced'])->each->toBe([1.2, 1.2, 1.2, 1.2])
        ->and(count(array_unique($timeline['hover']['moving'][0], SORT_REGULAR)))->toBeGreaterThan(1);

    $throws = [
        serverThrow(BlockFace::Flat, BlockFace::Round),
        serverThrow(BlockFace::Flat, BlockFace::Flat),
        serverThrow(BlockFace::Round, BlockFace::Round),
        serverThrow(BlockFace::Standing, BlockFace::Flat),
    ];
    $dt = 1 / 60;
    $moving = runJs(TOSS_PROBES, 'lifecycle', [['throws' => $throws, 'reduced' => false, 'dt' => $dt]]);
    $frames = array_column($moving['plays'], 'frames');
    expect(array_unique($frames))->toHaveCount(1)
        ->and($moving['plays'][0]['seconds'])->toBeGreaterThanOrEqual(2.57)
        ->and($moving['plays'][0]['seconds'])->toBeLessThanOrEqual(2.57 + 2 * $dt)
        ->and(count(array_unique($moving['hoverY'], SORT_REGULAR)))->toBeGreaterThan(1);

    $reduced = runJs(TOSS_PROBES, 'lifecycle', [['throws' => $throws, 'reduced' => true, 'dt' => $dt]]);
    foreach ($reduced['plays'] as $play) {
        expect($play['frames'])->toBeLessThanOrEqual(3)
            ->and($play['matchesPlan'])->toBeTrue();
    }
    expect(array_unique($reduced['hoverY'], SORT_REGULAR))->toBe([1.2]);

    // Only stage tweens move the blocks, so SCENE-REQ-007 applies to all of it.
    $blocks = repoFile('resources/js/scene/moonBlocks.js');
    expect($blocks)->toContain('stage.tween(')
        ->toContain('TIMELINE.toss')
        ->toContain('TIMELINE.rightDelay')
        ->not->toContain('requestAnimationFrame')
        ->not->toContain('setTimeout')
        ->not->toContain('setInterval');
});

it('TOSS-REQ-009: show, play, reset, hide and phase', function () {
    $throws = [serverThrow(BlockFace::Standing, BlockFace::Round), serverThrow(BlockFace::Flat, BlockFace::Round)];
    $run = runJs(TOSS_PROBES, 'lifecycle', [['throws' => $throws, 'reduced' => false, 'dt' => 1 / 60]]);

    expect($run['added'])->toBe(['moon-block-left', 'moon-block-right'])
        ->and($run['phases'])->toBe(['hidden', 'hover', 'hidden'])
        ->and($run['rejected'])->toBe(['playWhileHidden' => true, 'resetWhileHidden' => true, 'invalid' => true])
        ->and($run['visible'])->toBe([true, true])
        ->and($run['hidden'])->toBe([true, true])
        ->and($run['cameras'])->toBe(['throw']);
    foreach ($run['plays'] as $k => $play) {
        expect($play['phaseDuring'])->toBe('tossing')
            ->and($play['rejectedDuring'])->toBeTrue()
            ->and($play['resetDuring'])->toBeTrue()
            ->and($play['phaseAfter'])->toBe('rest')
            ->and($play['rejectedAtRest'])->toBeTrue()
            ->and($play['phaseAfterReset'])->toBe('hover')
            // The second toss is planned with toss number 1: matchesPlan compares with planToss(throw, k).
            ->and($play['matchesPlan'])->toBeTrue("toss {$k}")
            ->and($play['result']['shown'])->toBe(['left' => $throws[$k]['left'], 'right' => $throws[$k]['right']]);
    }
});

it('TOSS-REQ-010: window.__oracle.toss exists only in debug builds', function (bool $debug) {
    config()->set('app.debug', $debug);
    $this->withoutVite();

    $response = $this->get('/')->assertOk();
    $debug ? $response->assertSee('data-scene-debug', false) : $response->assertDontSee('data-scene-debug', false);

    $entry = repoFile('resources/js/stage.js');
    expect($entry)->toContain("import { createMoonBlocks } from './scene/moonBlocks.js';")
        ->toContain('createMoonBlocks(stage)')
        ->toMatch("/if \\(document\\.body\\.hasAttribute\\('data-scene-debug'\\)\\) \\{\\s+window\\.__oracle = \\{[^}]*\\btoss\\b[^}]*\\};/");
})->with(['debug' => [true], 'production' => [false]]);
