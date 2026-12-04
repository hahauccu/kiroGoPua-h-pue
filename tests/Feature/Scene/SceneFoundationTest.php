<?php

// Spec: .kiro/specs/scene-foundation/requirements.md

use App\Http\Middleware\SetLocale;

/** @return array<string, string> path => contents of every file under a repo directory */
function sourcesIn(string $dir): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(repoPath($dir), FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $files[substr($file->getPathname(), strlen(repoPath()) + 1)] = (string) file_get_contents($file->getPathname());
        }
    }

    return $files;
}

/** Front-end calls that would produce random numbers in the browser (SCENE-REQ-009). */
const BROWSER_RANDOM = '/Math\s*\.\s*random\s*\(|getRandomValues\s*\(/';

it('SCENE-REQ-001: three.js is pinned and Alpine.js installed through npm, and nothing loads from a CDN', function () {
    $package = repoJson('package.json');
    $lock = repoJson('package-lock.json');

    expect($package['dependencies']['three'])->toBe('0.187.0')
        ->and($package['dependencies'])->toHaveKey('alpinejs')
        ->and($lock['packages']['node_modules/three']['version'])->toBe('0.187.0');

    $sources = sourcesIn('resources/views') + sourcesIn('resources/js');
    $cdn = array_keys(array_filter($sources, fn (string $code) => preg_match('/cdn\.jsdelivr\.net|unpkg\.com|esm\.sh|cdnjs/', $code) === 1));
    expect($cdn)->toBe([]);
});

it('SCENE-REQ-002: Vite builds the stage entry and splits three.js into its own chunk', function () {
    $config = repoFile('vite.config.js');

    expect($config)->toContain("'resources/js/stage.js'")
        ->toContain("manualChunks: { three: ['three'] }")
        ->and(repoFile('resources/views/home.blade.php'))->toContain("'resources/js/stage.js'");
});

it('SCENE-REQ-003: the home page has the full-screen canvas behind the title, and the stage marks it ready after the first frame', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['x-data="stage"', '<canvas id="stage" x-ref="canvas"', '<main'], false)
        ->assertSee('aria-hidden="true"', false);

    expect(repoFile('resources/js/scene/stage.js'))->toContain("canvas.dataset.stageReady = 'true'");
});

it('SCENE-REQ-004: without WebGL the page shows a translated notice instead of the canvas', function () {
    $this->withoutVite();

    $this->get('/')->assertSee('x-show="!failed"', false)
        ->assertSee('x-cloak x-show="failed"', false)
        ->assertSee('3D could not start in this browser. Everything else still works.');
    $this->withCookie(SetLocale::COOKIE, 'zh_TW')->get('/')->assertSee('這個瀏覽器無法顯示 3D 畫面，其他功能仍可使用。');

    expect(repoFile('resources/js/stage.js'))->toContain("getContext('webgl2')")->toContain('this.failed = true')
        ->and(repoFile('resources/css/app.css'))->toContain('[x-cloak]');
});

it('SCENE-REQ-008: the stage resizes through viewport() and fitView() on every window resize', function () {
    $stage = repoFile('resources/js/scene/stage.js');

    expect($stage)->toContain("window.addEventListener('resize', resize)")
        ->toContain('viewport(canvas.clientWidth, canvas.clientHeight, window.devicePixelRatio)')
        ->toContain('applyView(fitView(VIEWS[viewName], camera.aspect))')
        ->and(runJs('resources/js/scene/views.js', 'MAX_PIXEL_RATIO'))->toBe(2);
});

it('SCENE-REQ-009: front-end code never generates random numbers', function () {
    $hits = array_keys(array_filter(sourcesIn('resources/js'), fn (string $code) => preg_match(BROWSER_RANDOM, $code) === 1));

    expect($hits)->toBe([]);
});

it('SCENE-REQ-009: the check catches the calls it is meant to catch', function (string $code, bool $caught) {
    expect(preg_match(BROWSER_RANDOM, $code) === 1)->toBe($caught);
})->with([
    ['const r = Math.random();', true],
    ['Math . random ()', true],
    ['crypto.getRandomValues(new Uint32Array(1))', true],
    ['self.crypto.getRandomValues(buf)', true],
    ["const { outcome } = await post('/ritual/throw');", false],
    ['// randomness lives on the server', false],
]);

it('SCENE-REQ-010: createStage exposes the interface later specs build on, and three.js objects stay out of Alpine data', function () {
    $stage = repoFile('resources/js/scene/stage.js');
    $entry = repoFile('resources/js/stage.js');

    foreach (['add:', 'tween:', 'sleep:', 'moveCamera,', 'onFrame(fn)', 'materials,', 'dispose()'] as $member) {
        expect($stage)->toContain($member);
    }
    expect($entry)->toContain('let stage = null;')
        ->and(preg_match('/this\.(stage|renderer|scene|camera)\s*=/', $entry))->toBe(0)
        ->and(runJs('tests/js/scene-probes.mjs', 'views'))->toHaveKeys(['home', 'draw', 'throw']);
});
