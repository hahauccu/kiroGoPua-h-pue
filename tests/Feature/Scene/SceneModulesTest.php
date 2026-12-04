<?php

// Spec: .kiro/specs/scene-foundation/requirements.md
// The modules run in Node (tests/js/harness.mjs); Pest generates the inputs and checks the results.

use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const PROBES = 'tests/js/scene-probes.mjs';

/** A frame step in seconds: mostly normal frames, sometimes negative, zero or a long stall. */
function frameStep(SeededRandomSource $rng): float
{
    return match ($rng->int(0, 5)) {
        0 => -$rng->int(1, 1000) / 1000,
        1 => 0.0,
        2 => $rng->int(51, 5000) / 1000,
        default => $rng->int(1, 50) / 1000,
    };
}

/** @return array{tweens: list<array{duration: float, delay: float}>, steps: list<float>, reduced: bool} */
function tweenCase(SeededRandomSource $rng): array
{
    $tweens = [];
    for ($i = 0, $n = $rng->int(1, 6); $i < $n; $i++) {
        $tweens[] = [
            'duration' => $rng->int(0, 3) === 0 ? 0.0 : $rng->int(1, 2000) / 1000,
            'delay' => $rng->int(0, 2) === 0 ? 0.0 : $rng->int(1, 1000) / 1000,
        ];
    }
    $steps = [];
    for ($i = 0, $n = $rng->int(1, 200); $i < $n; $i++) {
        $steps[] = frameStep($rng);
    }

    return ['tweens' => $tweens, 'steps' => $steps, 'reduced' => $rng->int(0, 4) === 0];
}

/**
 * @param  array{tweens: list<array{duration: float, delay: float}>, steps: list<float>, reduced: bool}  $case
 * @param  array<string, mixed>  $result
 */
function checkTweenCase(array $case, array $result): void
{
    foreach ($result['clamped'] as $k => $d) {
        $dt = $case['steps'][$k];
        expect($d)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(0.05);
        if ($dt >= 0 && $dt <= 0.05) {
            expect($d)->toEqual($dt);
        }
    }

    $open = 0;
    foreach ($case['tweens'] as $i => $tween) {
        $calls = $result['calls'][$i];
        $doneAt = $result['doneAtStep'][$i];
        $due = $tween['delay'] + $tween['duration'];

        if ($case['reduced']) {
            expect($calls)->toEqual([1])->and($doneAt)->toBe(0);
        }

        $previous = 0;
        foreach ($calls as $u) {
            expect($u)->toBeGreaterThanOrEqual($previous)->toBeLessThanOrEqual(1);
            $previous = $u;
        }

        $finishes = count(array_filter($calls, fn ($u) => $u == 1));
        expect($finishes)->toBe($doneAt === null ? 0 : 1, 'finishes exactly once')
            ->and($result['resolved'][$i])->toBe($doneAt === null ? 0 : 1, 'promise resolves exactly once');

        if ($doneAt === null) {
            $open++;
            expect(end($result['cumulative']))->toBeLessThan($due + 1e-9, 'a due tween must have finished');
        } else {
            expect(end($calls))->toEqual(1);
            if (! $case['reduced']) {
                expect($result['cumulative'][$doneAt])->toBeGreaterThanOrEqual($due - 1e-9, 'finished too early');
                foreach ($result['cumulative'] as $k => $total) {
                    if ($total >= $due + 1e-9) {
                        expect($doneAt)->toBeLessThanOrEqual($k, 'finished late');
                        break;
                    }
                }
            }
        }
    }

    expect($result['left'])->toBe($open);
}

it('SCENE-REQ-005, SCENE-REQ-007: tweens progress monotonically, finish exactly once and on time', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $cases[] = tweenCase($rng);
            }

            return [$cases];
        },
        function (array $cases) {
            foreach (runJs(PROBES, 'simulateTweens', [$cases]) as $i => $result) {
                checkTweenCase($cases[$i], $result);
            }
        },
        runs: 20,
    );
});

it('SCENE-REQ-005: the frame-step clamp and the float snap, by example', function () {
    [$result] = runJs(PROBES, 'simulateTweens', [[
        ['tweens' => [['duration' => 0.1, 'delay' => 0.02]], 'steps' => [0.03, 0.03, 0.03, 0.03, 0.5], 'reduced' => false],
    ]]);

    // 0.03 × 4 sums to 0.1199…; the tween is due at 0.12 and must finish on that frame, not the next.
    expect($result['doneAtStep'])->toBe([3])
        ->and($result['clamped'])->toEqual([0.03, 0.03, 0.03, 0.03, 0.05]);
});

it('SCENE-REQ-006: any aspect ratio keeps the look-at point and direction and only pulls back on narrow screens', function () {
    $views = runJs(PROBES, 'views');

    Property::forAll(
        function (SeededRandomSource $rng) {
            $aspects = [];
            for ($i = 0; $i < 20; $i++) {
                $aspects[] = $rng->int(300, 3000) / 1000;
            }

            return [$aspects];
        },
        function (array $aspects) use ($views) {
            foreach (runJs(PROBES, 'fitAll', [$aspects]) as $i => $fitted) {
                $aspect = $aspects[$i];
                foreach ($views as $name => $view) {
                    $got = $fitted[$name];
                    $from = array_map(fn ($p, $l) => $p - $l, $view['pos'], $view['look']);
                    $to = array_map(fn ($p, $l) => $p - $l, $got['pos'], $got['look']);
                    $distance = sqrt(array_sum(array_map(fn ($v) => $v * $v, $from)));
                    $fittedDistance = sqrt(array_sum(array_map(fn ($v) => $v * $v, $to)));
                    $expected = $distance * max(1, 1.3 / $aspect);

                    expect($got['look'])->toEqual($view['look'])
                        ->and(abs($fittedDistance - $expected))->toBeLessThan(1e-9 * $expected)
                        ->and($fittedDistance)->toBeGreaterThanOrEqual($distance - 1e-12);
                    foreach ($from as $axis => $v) {
                        expect(abs($v / $distance - $to[$axis] / $fittedDistance))->toBeLessThan(1e-9);
                    }
                }
            }
        },
        runs: 10,
    );
});

it('SCENE-REQ-008: any canvas size gets a non-zero renderer size and a pixel ratio of at most 2', function () {
    $ratios = [0, -1, 0.5, 1, 1.5, 2, 2.625, 3, 4];

    Property::forAll(
        function (SeededRandomSource $rng) use ($ratios) {
            $sizes = [];
            for ($i = 0; $i < 25; $i++) {
                $sizes[] = [$rng->int(0, 4000), $rng->int(0, 4000), $ratios[$rng->int(0, count($ratios) - 1)]];
            }

            return [$sizes];
        },
        function (array $sizes) {
            foreach (runJs(PROBES, 'viewports', [$sizes]) as $i => $got) {
                [$w, $h, $dpr] = $sizes[$i];
                expect($got['width'])->toBe(max(1, $w))
                    ->and($got['height'])->toBe(max(1, $h))
                    ->and($got['aspect'])->toEqual(max(1, $w) / max(1, $h))
                    ->and($got['pixelRatio'])->toEqual($dpr > 0 ? min($dpr, 2) : 1);
            }
        },
        runs: 8,
    );
});

it('SCENE-REQ-003, SCENE-REQ-007: the set has the background, fog, lights, floor and throw mat; the candle is steady when motion is reduced', function () {
    $set = runJs(PROBES, 'describeSet');

    expect($set['background'])->toBe(0x1C0F0B)
        ->and($set['fog'])->toBe(['isFog' => true, 'near' => 8, 'far' => 18])
        ->and(array_column($set['lights'], 'type', 'name'))->toBe([
            'hemisphere' => 'HemisphereLight', 'key' => 'DirectionalLight', 'candle' => 'PointLight',
        ])
        ->and(array_column($set['lights'], 'castShadow', 'name')['key'])->toBeTrue()
        ->and(array_column($set['children'], 'receiveShadow', 'name'))->toMatchArray(['floor' => true, 'throw-mat' => true])
        ->and($set['materials'])->toBe(['lacquer', 'lacquerFlat', 'gold', 'wood', 'woodDark'])
        ->and($set['candle']['reduced'])->toEqual([14, 14, 14])
        ->and(array_unique($set['candle']['moving']))->toHaveCount(3);
});
