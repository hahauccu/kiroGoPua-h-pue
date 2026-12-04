<?php

// Spec: .kiro/specs/stick-shake-animation/requirements.md
// Pure modules run in Node through tests/js/harness.mjs; Pest generates inputs and checks the results.

use App\Domain\Ritual\Stick;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const SHAKE_PROBES = 'tests/js/scene-probes.mjs';

/** An increasing progress sequence from just above 0 to exactly 1, cut into 1–300 frames. */
function progressSequence(SeededRandomSource $rng): array
{
    $cuts = [];
    for ($i = 0, $n = $rng->int(0, 299); $i < $n; $i++) {
        $cuts[] = $rng->int(1, 999_999) / 1_000_000;
    }
    sort($cuts);
    $cuts[] = 1.0;

    return array_values(array_unique($cuts, SORT_REGULAR));
}

it('SHAKE-REQ-001: play() only accepts the server stick object; planDraw() only accepts 1–60', function () {
    $candidates = [
        ['number' => 27, 'label' => '第二十七首'],
        ['number' => 1, 'label' => '第一首'],
        ['number' => 60, 'label' => '第六十首'],
        ['number' => 0, 'label' => '第〇首'],
        ['number' => 61, 'label' => 'x'],
        ['number' => 2.5, 'label' => 'x'],
        ['number' => '3', 'label' => '第三首'],
        ['number' => 3],
        ['number' => 3, 'label' => ''],
        null,
    ];

    $got = runJs(SHAKE_PROBES, 'validity', [$candidates]);

    expect(array_column($got, 'valid'))->toBe([true, true, true, false, false, false, false, false, false, false])
        ->and(array_column($got, 'planned'))->toBe([true, true, true, false, false, false, false, true, true, false]);

    $cylinder = repoFile('resources/js/scene/stickCylinder.js');
    expect($cylinder)->toContain('if (!isValidStick(stick)) {')
        ->toContain('arrange(planDraw(stick.number), stick.label)');
});

it('SHAKE-REQ-002: for every stick number the cylinder shows 36 distinct numbers and only the chosen one is the drawn number', function () {
    $numbers = range(1, 60);

    foreach (runJs(SHAKE_PROBES, 'plans', [$numbers]) as $i => $result) {
        $n = $numbers[$i];
        $plan = $result['plan'];

        expect($result['same'])->toBeTrue("plan for {$n} is deterministic")
            ->and($plan['numbers'])->toHaveCount(36)
            ->and(array_unique($plan['numbers']))->toHaveCount(36)
            ->and($plan['numbers'][$plan['chosenIndex']])->toBe($n)
            ->and(array_keys($plan['numbers'], $n))->toBe([$plan['chosenIndex']])
            ->and(min($plan['numbers']))->toBeGreaterThanOrEqual(1)
            ->and(max($plan['numbers']))->toBeLessThanOrEqual(60);
    }
});

it('SHAKE-REQ-003, SHAKE-REQ-004: the chosen stick slides out steadily and alone, every frame is finite and repeatable', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $cases[] = ['number' => $rng->int(1, 60), 'progress' => progressSequence($rng)];
            }

            return [$cases];
        },
        function (array $cases) {
            foreach (runJs(SHAKE_PROBES, 'shakeRuns', [$cases]) as $i => $run) {
                $chosen = $run['chosen'];
                for ($k = 1; $k < count($chosen); $k++) {
                    expect($chosen[$k])->toBeGreaterThanOrEqual($chosen[$k - 1], 'chosen stick never slides back');
                }
                expect(end($chosen))->toBeGreaterThanOrEqual(1.05)
                    ->and(min($run['othersMin']))->toBeGreaterThanOrEqual(0)
                    ->and(max($run['othersMax']))->toBeLessThanOrEqual(0.2)
                    ->and($run['finalOverLimit'])->toBe([$run['chosenIndex']])
                    ->and($run['finite'])->toBeTrue()
                    ->and($run['deterministic'])->toBeTrue("stick {$cases[$i]['number']}");
            }
        },
        runs: 15,
    );
});

it('SHAKE-REQ-005: every draw has the same stages and length, and reduced motion reuses the stage tweens', function () {
    $timeline = runJs(SHAKE_PROBES, 'timeline');

    expect(array_keys($timeline))->toBe(['gather', 'lift', 'shake', 'drop', 'present'])
        ->and(array_sum($timeline))->toEqualWithDelta(7.93, 1e-9);

    // The cylinder only animates through stage.tween()/moveCamera(), which finish at once under reduced motion (SCENE-REQ-007).
    $cylinder = repoFile('resources/js/scene/stickCylinder.js');
    expect(substr_count($cylinder, 'stage.tween('))->toBeGreaterThanOrEqual(7)
        ->and($cylinder)->not->toContain('requestAnimationFrame')
        ->not->toContain('setTimeout')
        ->not->toContain('setInterval');
});

it('SHAKE-REQ-006: stick labels in the browser match Stick::label() for 1–60', function () {
    $labels = runJs(SHAKE_PROBES, 'labels');

    foreach (range(1, 60) as $n) {
        expect($labels[$n - 1])->toBe((new Stick($n))->label());
    }
});

it('SHAKE-REQ-007, SHAKE-REQ-008: idle turning, play/reset/phase', function () {
    $cylinder = repoFile('resources/js/scene/stickCylinder.js');

    expect($cylinder)->toContain("if (!playing && phase === 'idle' && !stage.reducedMotion) {")
        ->toContain('return {
        play,
        reset,')
        ->toContain('get phase()')
        ->toContain("phase = 'presented';")
        ->toContain("throw new Error('Cannot reset while the draw animation is playing');");
});

it('SHAKE-REQ-009: window.__oracle exists only in debug builds', function (bool $debug) {
    config()->set('app.debug', $debug);
    $this->withoutVite();

    $response = $this->get('/')->assertOk();
    $debug ? $response->assertSee('data-scene-debug', false) : $response->assertDontSee('data-scene-debug', false);

    // Later animation specs add their own members to the same handle.
    expect(repoFile('resources/js/stage.js'))->toMatch("/if \\(document\\.body\\.hasAttribute\\('data-scene-debug'\\)\\) \\{\\s+window\\.__oracle = \\{ stage, draw[ ,a-z]*\\};/");
})->with(['debug' => [true], 'production' => [false]]);
