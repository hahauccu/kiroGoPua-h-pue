<?php

// Spec: .kiro/specs/slip-cabinet-animation/requirements.md
// Pure modules run in Node through tests/js/harness.mjs; Pest generates inputs and checks the results.
// simulate() also runs slipCabinet.js itself against a stand-in canvas and stage.

use App\Domain\Poems\PoemCatalog;
use App\Domain\Ritual\Stick;
use App\Http\Resources\PoemResource;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const CABINET_PROBES = 'tests/js/slip-cabinet-probes.mjs';

/** An increasing progress sequence from just above 0 to exactly 1, cut into 1–300 frames. */
function cabinetProgress(SeededRandomSource $rng): array
{
    $cuts = [];
    for ($i = 0, $n = $rng->int(0, 299); $i < $n; $i++) {
        $cuts[] = $rng->int(1, 999_999) / 1_000_000;
    }
    sort($cuts);
    $cuts[] = 1.0;

    return array_values(array_unique($cuts, SORT_REGULAR));
}

/** $min to $max random CJK characters (U+4E00–U+9FFF). */
function cabinetText(SeededRandomSource $rng, int $min, int $max): string
{
    $text = '';
    for ($i = 0, $n = $rng->int($min, $max); $i < $n; $i++) {
        $text .= mb_chr($rng->int(0x4E00, 0x9FFF), 'UTF-8');
    }

    return $text;
}

/** Any poem JSON that CAB-REQ-001 accepts. */
function cabinetFortune(SeededRandomSource $rng): array
{
    return [
        'number' => $rng->int(1, 60),
        'label' => cabinetText($rng, 1, 5),
        'ganzhi' => cabinetText($rng, 1, 2),
        'lines' => [cabinetText($rng, 1, 7), cabinetText($rng, 1, 7), cabinetText($rng, 1, 7), cabinetText($rng, 1, 7)],
        'grade' => $rng->int(0, 1) === 0 ? null : ['zh' => cabinetText($rng, 1, 2), 'en' => 'Good'],
    ];
}

/** The 60 GET /ritual/fortune bodies, as PoemResource renders them. */
function cabinetRealPoems(): array
{
    $poems = [];
    foreach (app(PoemCatalog::class)->load() as $poem) {
        $poems[] = json_decode((string) json_encode((new PoemResource($poem))->resolve()), true);
    }

    return $poems;
}

function cabinetSample(int $number, ?array $grade = ['zh' => '中平', 'en' => 'Average']): array
{
    return [
        'number' => $number,
        'label' => (new Stick($number))->label(),
        'ganzhi' => (new Stick($number))->ganzhi(),
        'lines' => ['甲乙丙丁戊己庚', '辛壬癸子丑寅卯', '辰巳午未申酉戌', '亥天地玄黃宇宙'],
        'grade' => $grade,
    ];
}

/** Runs slipCabinet.js once per motion setting: poem 27 (real), reset, then sample No. 3 without a grade. */
function cabinetSimulation(bool $reduced = false): array
{
    static $cache = [];

    return $cache[$reduced ? 'reduced' : 'full'] ??= runJs(CABINET_PROBES, 'simulate', [[
        'fortunes' => [cabinetRealPoems()[26], cabinetSample(3, null)],
        'invalid' => [
            ['number' => 61] + cabinetSample(3),
            ['lines' => ['一', '二', '三']] + cabinetSample(3),
            ['grade' => ['zh' => '上上吉']] + cabinetSample(3),
            null,
        ],
        'reduced' => $reduced,
    ]]);
}

/** Glyph characters in order, as one string. */
function cabinetGlyphText(array $layout): string
{
    return implode('', array_column($layout['glyphs'], 'ch'));
}

/** Distance from point $p to the convex polygon $corners (all [x, z]); 0 inside. */
function cabinetDistanceToPolygon(array $p, array $corners): float
{
    $best = INF;
    $signs = [];
    $count = count($corners);
    for ($i = 0; $i < $count; $i++) {
        [$ax, $az] = $corners[$i];
        [$bx, $bz] = $corners[($i + 1) % $count];
        $signs[] = ($bx - $ax) * ($p[1] - $az) - ($bz - $az) * ($p[0] - $ax) >= 0;
        $t = max(0, min(1, (($p[0] - $ax) * ($bx - $ax) + ($p[1] - $az) * ($bz - $az)) / (($bx - $ax) ** 2 + ($bz - $az) ** 2)));
        $best = min($best, hypot($p[0] - ($ax + $t * ($bx - $ax)), $p[1] - ($az + $t * ($bz - $az))));
    }

    // Inside a convex polygon the point is on the same side of every edge.
    return count(array_unique($signs)) === 1 ? 0.0 : $best;
}

it('CAB-REQ-001: play() only accepts the server poem JSON and leaves the cabinet as it was otherwise', function () {
    $ok = cabinetSample(27);
    $candidates = [
        $ok,
        cabinetSample(1, null),
        ['number' => 60, 'label' => '第六十首', 'lines' => ['一', '二', '三', '四']] + cabinetSample(60),
        // Lengths count Unicode characters: five astral-plane characters are ten UTF-16 code units.
        ['label' => '𠀀𠀁𠀂𠀃𠀄'] + $ok,
        array_diff_key($ok, ['number' => true]),
        ['number' => 0] + $ok,
        ['number' => 61] + $ok,
        ['number' => 2.5] + $ok,
        ['number' => '3'] + $ok,
        ['label' => ''] + $ok,
        ['label' => '第二十七首首'] + $ok,
        ['ganzhi' => '甲子丑'] + $ok,
        ['ganzhi' => 1] + $ok,
        ['lines' => ['一', '二', '三']] + $ok,
        ['lines' => ['一', '二', '三', '四', '五']] + $ok,
        ['lines' => ['一二三四五六七八', '二', '三', '四']] + $ok,
        ['lines' => ['', '二', '三', '四']] + $ok,
        ['lines' => '一二三四'] + $ok,
        ['grade' => ['zh' => '上上吉']] + $ok,
        ['grade' => ['en' => 'Good']] + $ok,
        ['grade' => '大吉'] + $ok,
        array_diff_key($ok, ['grade' => true]),
        null,
        [],
    ];
    $expected = [true, true, true, true, ...array_fill(0, 20, false)];

    $got = runJs(CABINET_PROBES, 'validity', [$candidates]);
    expect(array_column($got, 'valid'))->toBe($expected)
        ->and(array_column($got, 'layoutThrows'))->toBe(array_map(fn ($v) => ! $v, $expected));

    // Every real GET /ritual/fortune body is accepted.
    $real = runJs(CABINET_PROBES, 'validity', [cabinetRealPoems()]);
    expect(array_unique(array_column($real, 'valid')))->toBe([true]);

    // The real module: invalid responses reject without changing phase, drawers or slip, before and after a play.
    $sim = cabinetSimulation();
    foreach ([...$sim['invalidBefore'], ...$sim['invalidAfter']] as $attempt) {
        expect($attempt)->toBe(['state' => 'rejected', 'same' => true]);
    }
    expect($sim['first']['result'])->toBe(['number' => 27, 'opened' => 27])
        ->and($sim['second']['result'])->toBe(['number' => 3, 'opened' => 3]);

    $source = repoFile('resources/js/scene/slipCabinet.js');
    expect(strpos($source, 'if (!isValidFortune(fortune)) {'))->toBeLessThan(strpos($source, 'playing = true;'));
});

it('CAB-REQ-002: the slip shows only the server text plus the fixed title and seal; resources/js holds no poem line', function () {
    $set = json_decode(repoFile('resources/poems/liushi-jiazi.json'), true);
    $lines = [];
    foreach ($set['poems'] as $poem) {
        array_push($lines, ...$poem['lines']);
    }
    expect($lines)->toHaveCount(240);

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(repoPath('resources/js'), FilesystemIterator::SKIP_DOTS));
    $scanned = 0;
    foreach ($files as $file) {
        $text = (string) file_get_contents($file->getPathname());
        $scanned++;
        foreach ($lines as $line) {
            expect(str_contains($text, $line))->toBeFalse("{$file->getPathname()} contains the poem line {$line}");
        }
    }
    expect($scanned)->toBeGreaterThanOrEqual(10);

    // The canvas of the real module receives exactly the layout's characters, which are the server's text.
    $sim = cabinetSimulation();
    $poem = cabinetRealPoems()[26];
    $sample = cabinetSample(3, null);
    expect($sim['first']['slipTexts'])->toBe($sim['first']['layoutTexts'])
        ->and(implode('', $sim['first']['slipTexts']))->toBe($poem['label'].$poem['ganzhi'].implode('', $poem['lines']).($poem['grade']['zh'] ?? '').'六十甲子籤靈籤')
        ->and(implode('', $sim['second']['slipTexts']))->toBe($sample['label'].$sample['ganzhi'].implode('', $sample['lines']).'六十甲子籤靈籤');

    $source = repoFile('resources/js/scene/slipCabinet.js');
    expect($source)->toContain('const layout = slipLayout(fortune);')
        ->toContain('g.fillText(glyph.ch, 0, 0);')
        ->and(substr_count($source, 'fillText('))->toBe(3); // slip glyphs, drawer numerals, the signboard
});

it('CAB-REQ-003: 60 drawers in 10 columns × 6 rows, No. 1 top right, each inside the cabinet front', function () {
    $got = runJs(CABINET_PROBES, 'cells');
    $cab = $got['cabinet'];
    $seen = [];
    foreach ($got['cells'] as $i => $cell) {
        $n = $i + 1;
        [$x, $y, $z] = $cell['local'];
        expect($cell['number'])->toBe($n)
            ->and($cell['col'])->toBe(($n - 1) % 10)
            ->and($cell['row'])->toBe(intdiv($n - 1, 10))
            ->and($x)->toEqualWithDelta($cab['width'] / 2 - 0.09 - ($cell['col'] + 0.5) * $cab['cell'], 1e-12)
            ->and($y)->toEqualWithDelta($cab['y'] + $cab['height'] / 2 - 0.1 - ($cell['row'] + 0.5) * $cab['cell'], 1e-12)
            ->and(abs($x) + $cab['face'] / 2)->toBeLessThanOrEqual($cab['width'] / 2)
            ->and($y - $cab['face'] / 2)->toBeGreaterThanOrEqual($cab['y'] - $cab['height'] / 2)
            ->and($y + $cab['face'] / 2)->toBeLessThanOrEqual($cab['y'] + $cab['height'] / 2)
            ->and($z)->toBeGreaterThanOrEqual($cab['depth'] / 2);
        foreach ($cell['roundTrip'] as $axis => $v) {
            expect($v)->toEqualWithDelta($cell['local'][$axis], 1e-12);
        }
        $seen[] = "{$cell['col']},{$cell['row']}";
    }
    expect(array_unique($seen))->toHaveCount(60)
        ->and($got['rejects'])->toBe([true, true, true, true, true]);

    // No. 1 is the top-right drawer: largest x (right, seen from the front) and largest y.
    $xs = array_map(fn ($c) => $c['local'][0], $got['cells']);
    $ys = array_map(fn ($c) => $c['local'][1], $got['cells']);
    expect($got['cells'][0]['local'][0])->toBe(max($xs))
        ->and($got['cells'][0]['local'][1])->toBe(max($ys));

    // The real module puts drawer n where drawerCell(n) says.
    foreach (cabinetSimulation()['drawerPositions'] as $i => $drawer) {
        expect($drawer['name'])->toBe('drawer-'.($i + 1))
            ->and($drawer['pos'])->toBe($got['cells'][$i]['local']);
    }
});

it('CAB-REQ-004: drawer numerals match Stick::numeral() for 1–60, on the module and on the painted fronts', function () {
    $labels = runJs(CABINET_PROBES, 'labels');
    $painted = cabinetSimulation()['drawerTexts'];
    expect($painted)->toHaveCount(60);
    foreach (range(1, 60) as $n) {
        $numeral = (new Stick($n))->numeral();
        expect($labels[$n - 1])->toBe($numeral)
            ->and($painted[$n - 1])->toBe($numeral);
    }
    expect($labels[26])->toBe('二十七');
});

it('CAB-REQ-005, CAB-REQ-006, CAB-REQ-007: only the chosen drawer opens, the slip pose is sound and ends facing the camera, every frame is repeatable', function () {
    $info = runJs(CABINET_PROBES, 'timeline');
    $cells = runJs(CABINET_PROBES, 'cells')['cabinet'];
    $rest = $info['rest'];
    $eye = $info['views']['slip']['pos'];
    $toEye = array_map(fn ($e, $p) => $e - $p, $eye, $rest['pos']);
    $toEyeLength = sqrt(array_sum(array_map(fn ($v) => $v * $v, $toEye)));
    // CAB-REQ-006: the resting slip faces the slip camera.
    foreach ($rest['normal'] as $axis => $v) {
        expect($v)->toEqualWithDelta($toEye[$axis] / $toEyeLength, 1e-9);
    }

    Property::forAll(
        function (SeededRandomSource $rng) {
            $cases = [];
            for ($i = 0; $i < 10; $i++) {
                $cases[] = ['number' => $rng->int(1, 60), 'progress' => cabinetProgress($rng)];
            }

            return [$cases];
        },
        function (array $cases) use ($cells, $rest) {
            $first = runJs(CABINET_PROBES, 'runs', [$cases]);
            // CAB-REQ-007: a second Node process gives exactly the same frames.
            expect(runJs(CABINET_PROBES, 'runs', [$cases]))->toBe($first);

            foreach ($first as $i => $run) {
                $n = $cases[$i]['number'];
                // CAB-REQ-005
                expect($run['index'])->toBe($n - 1)
                    ->and($run['indices'])->toBe([$n - 1])
                    ->and($run['othersMax'])->toEqual(0);
                foreach ($run['pulls'] as $k => $pull) {
                    expect($pull)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(0.3);
                    if ($k > 0) {
                        expect($pull)->toBeGreaterThanOrEqual($run['pulls'][$k - 1]);
                    }
                }
                expect(end($run['pulls']))->toEqual(0.3)
                    ->and(min($run['glows']))->toBeGreaterThanOrEqual(0)
                    ->and(max($run['glows']))->toBeLessThanOrEqual(0.5);

                // CAB-REQ-006
                expect($run['finite'])->toBeTrue()
                    ->and($run['localCheck'])->toBeLessThan(1e-12);
                foreach ($run['normalLen'] as $k => $length) {
                    expect(abs($length - 1))->toBeLessThan(1e-12)
                        ->and(abs($run['topLen'][$k] - 1))->toBeLessThan(1e-12)
                        ->and(abs($run['dots'][$k]))->toBeLessThan(1e-12)
                        ->and($run['localZ'][$k])->toBeGreaterThan($cells['depth'] / 2);
                }
                // Starts lying inside the pulled-out drawer box.
                [$sx, $sy, $sz] = $run['start'];
                [$cx, $cy, $cz] = $run['cell'];
                $halfWidth = $cells['slip']['width'] * 0.35 / 2;
                $halfLength = $cells['slip']['height'] * 0.35 / 2;
                expect(abs($sx - $cx) + $halfWidth)->toBeLessThanOrEqual($cells['box']['width'] / 2)
                    ->and(abs($sy - $cy))->toBeLessThanOrEqual($cells['box']['height'] / 2)
                    ->and($sz + $halfLength)->toBeLessThanOrEqual($cz + $cells['pull'])
                    ->and($sz - $halfLength)->toBeGreaterThanOrEqual($cz + $cells['pull'] - $cells['box']['depth']);
                // Ends at the same pose for every number.
                expect($run['last']['visible'])->toBeTrue()
                    ->and($run['last']['scale'])->toEqual($rest['scale']);
                foreach (['pos', 'normal', 'top'] as $key) {
                    foreach ($rest[$key] as $axis => $v) {
                        expect($run['last'][$key][$axis])->toEqualWithDelta($v, 1e-12);
                    }
                }
                // CAB-REQ-007
                expect($run['deterministic'])->toBeTrue("poem {$n}");
            }
        },
        runs: 15,
    );
});

it('CAB-REQ-005: the three.js cabinet keeps the other 59 drawers shut and dark on every frame', function () {
    $sim = cabinetSimulation();
    foreach (['first' => 27, 'second' => 3] as $key => $n) {
        $play = $sim[$key];
        expect($play['othersMax'])->toEqual(0)
            ->and($play['final']['opened'])->toBe($n);
        foreach ($play['final']['pulls'] as $i => $pull) {
            expect($pull)->toEqualWithDelta($i === $n - 1 ? 0.3 : 0.0, 1e-12);
        }
    }
});

it('CAB-REQ-008: any valid poem and the 60 real poems lay out inside the paper, without overlapping glyphs, in order', function () {
    $check = function (array $fortune, array $layout) {
        expect($layout['width'])->toBe(600)->and($layout['height'])->toBe(1180);
        $boxes = [];
        foreach ($layout['glyphs'] as $g) {
            $h = $g['size'] / 2;
            $box = [$g['x'] - $h, $g['y'] - $h, $g['x'] + $h, $g['y'] + $h];
            expect($box[0])->toBeGreaterThanOrEqual(0)
                ->and($box[1])->toBeGreaterThanOrEqual(0)
                ->and($box[2])->toBeLessThanOrEqual(600)
                ->and($box[3])->toBeLessThanOrEqual(1180);
            foreach ($boxes as [$other, $ch]) {
                $overlapX = min($box[2], $other[2]) - max($box[0], $other[0]);
                $overlapY = min($box[3], $other[3]) - max($box[1], $other[1]);
                expect($overlapX > 1e-9 && $overlapY > 1e-9)->toBeFalse("{$g['ch']} overlaps {$ch}");
            }
            $boxes[] = [$box, $g['ch']];
        }
        $expected = $fortune['label'].$fortune['ganzhi'].implode('', $fortune['lines']).($fortune['grade']['zh'] ?? '').'六十甲子籤靈籤';
        expect(cabinetGlyphText($layout))->toBe($expected);
        $roles = array_column($layout['glyphs'], 'role');
        expect(array_count_values($roles)['grade'] ?? 0)->toBe(mb_strlen($fortune['grade']['zh'] ?? ''));
    };

    Property::forAll(
        function (SeededRandomSource $rng) {
            $fortunes = [];
            for ($i = 0; $i < 20; $i++) {
                $fortunes[] = cabinetFortune($rng);
            }

            return [$fortunes];
        },
        function (array $fortunes) use ($check) {
            foreach (runJs(CABINET_PROBES, 'layouts', [$fortunes]) as $i => $layout) {
                $check($fortunes[$i], $layout);
            }
        },
        runs: 15,
    );

    $real = cabinetRealPoems();
    expect($real)->toHaveCount(60);
    foreach (runJs(CABINET_PROBES, 'layouts', [$real]) as $i => $layout) {
        $check($real[$i], $layout);
    }
    // The longest case: 5-character label, 2-character ganzhi, four 7-character lines and a 2-character grade.
    $longest = ['label' => '第六十首首', 'lines' => array_fill(0, 4, '一二三四五六七'), 'grade' => ['zh' => '上上']] + cabinetSample(60);
    $check($longest, runJs(CABINET_PROBES, 'layouts', [[$longest]])[0]);
});

it('CAB-REQ-009: every poem has the same stages and length; reduced motion finishes in a few frames', function () {
    $info = runJs(CABINET_PROBES, 'timeline');
    expect(array_keys($info['timeline']))->toBe(['approach', 'seek', 'open', 'lift', 'present'])
        ->and(array_sum($info['timeline']))->toEqualWithDelta(4.2, 1e-9)
        ->and($info['total'])->toEqualWithDelta(4.2, 1e-9)
        ->and(array_column($info['segments'], 'key'))->toBe(array_keys($info['timeline']))
        ->and(array_column($info['segments'], 'phase'))->toBe(['approaching', 'seeking', 'opening', 'lifting', 'presenting'])
        ->and(array_column($info['segments'], 'view'))->toBe(['cabinet', null, null, null, 'slip']);

    // Full motion at 60 fps: both poems take the same number of frames, about 4.2 s.
    $full = cabinetSimulation();
    expect($full['first']['steps'])->toBe($full['second']['steps'])
        ->and(abs($full['first']['steps'] - 4.2 * 60))->toBeLessThanOrEqual(6);

    // Reduced motion: each stage's tween finishes on its next frame (SCENE-REQ-007).
    $reduced = cabinetSimulation(true);
    foreach (['first', 'second'] as $key) {
        $play = $reduced[$key];
        expect($play['steps'])->toBeLessThanOrEqual(6)
            ->and($play['final']['phase'])->toBe('presented')
            ->and($play['final']['slip']['scale'])->toEqualWithDelta($play['expectedEnd']['scale'], 1e-12);
        foreach (['pos', 'normal', 'top'] as $vector) {
            foreach ($play['expectedEnd'][$vector] as $axis => $v) {
                expect($play['final']['slip'][$vector][$axis])->toEqualWithDelta($v, 1e-9);
            }
        }
    }

    $source = repoFile('resources/js/scene/slipCabinet.js');
    expect($source)->toContain('stage.tween(length, (u) => apply(cabinetPose(number, t0 + u * length)))')
        ->not->toContain('requestAnimationFrame')
        ->not->toContain('setTimeout')
        ->not->toContain('setInterval');
});

it('CAB-REQ-010: the cabinet, its stand and a pulled drawer stay at least 0.3 from the mat and the stick cylinder', function () {
    $corners = runJs(CABINET_PROBES, 'footprint')['world'];
    expect($corners)->toHaveCount(4);
    $mat = cabinetDistanceToPolygon([0, 0.6], $corners) - 1.9;
    $cylinder = cabinetDistanceToPolygon([0, -0.9], $corners) - 0.5;
    expect($mat)->toBeGreaterThanOrEqual(0.3)
        ->and($cylinder)->toBeGreaterThanOrEqual(0.3);

    // The footprint really is around the cabinet: its centre is inside.
    expect(cabinetDistanceToPolygon([-2.9, -1.4], $corners))->toBe(0.0);
});

it('CAB-REQ-011: at 16:9 and 9:16 the cabinet view shows all 60 drawer fronts and the slip view frames the resting slip', function () {
    expect(repoFile('resources/js/scene/stage.js'))->toContain('new THREE.PerspectiveCamera(42,');

    foreach (runJs(CABINET_PROBES, 'framing', [[16 / 9, 9 / 16]]) as $frame) {
        expect($frame['drawers'])->toHaveCount(60 * 2 * 4); // closed and pulled out, four corners each
        foreach ([...$frame['drawers'], ...$frame['slip']] as $p) {
            expect(abs($p['x']))->toBeLessThanOrEqual(1)
                ->and(abs($p['y']))->toBeLessThanOrEqual(1)
                ->and($p['depth'])->toBeGreaterThan(0.05); // beyond the near plane
        }
        expect(abs($frame['slipCentre']['x']))->toBeLessThan(1e-9)
            ->and(abs($frame['slipCentre']['y']))->toBeLessThan(1e-9)
            ->and($frame['facing'])->toBeGreaterThan(1 - 1e-9);
    }
});

it('CAB-REQ-012: play/reset/phase, busy calls throw, and another poem plays after reset', function () {
    $sim = cabinetSimulation();
    $phases = ['approaching', 'seeking', 'opening', 'lifting', 'presenting', 'presented'];
    expect($sim['initial']['phase'])->toBe('idle')
        ->and($sim['first']['phases'])->toBe($phases)
        ->and($sim['first']['busyPlay'])->toBe('rejected')
        ->and($sim['first']['busyReset'])->toBe('rejected')
        ->and($sim['first']['final']['phase'])->toBe('presented')
        ->and($sim['first']['final']['slip']['visible'])->toBeTrue();

    $after = $sim['reset']['after'];
    expect($after['phase'])->toBe('idle')
        ->and($after['opened'])->toBeNull()
        ->and($after['slip']['visible'])->toBeFalse()
        ->and(array_unique($after['pulls']))->toEqual([0])
        ->and(array_unique($after['glows']))->toEqual([0])
        ->and($sim['cameraMoves'])->toBe(['cabinet', 'slip', 'home', 'cabinet', 'slip']);

    expect($sim['second']['phases'])->toBe($phases)
        ->and($sim['second']['result'])->toBe(['number' => 3, 'opened' => 3])
        ->and($sim['second']['final']['slipNumber'])->toBe(3);

    $source = repoFile('resources/js/scene/slipCabinet.js');
    expect($source)->toContain('get phase()')
        ->toContain("throw new Error('The cabinet animation is already playing');")
        ->toContain("throw new Error('Cannot reset while the cabinet animation is playing');");
});

it('CAB-REQ-013: window.__oracle.cabinet exists only in debug builds', function (bool $debug) {
    config()->set('app.debug', $debug);
    $this->withoutVite();
    $response = $this->get('/')->assertOk();
    $debug ? $response->assertSee('data-scene-debug', false) : $response->assertDontSee('data-scene-debug', false);

    $entry = repoFile('resources/js/stage.js');
    expect($entry)->toContain('createSlipCabinet(stage)')
        ->toMatch("/if \\(document\\.body\\.hasAttribute\\('data-scene-debug'\\)\\) \\{\\s+window\\.__oracle = \\{[^}]*\\bcabinet\\b[^}]*\\};/");
})->with(['debug' => [true], 'production' => [false]]);
