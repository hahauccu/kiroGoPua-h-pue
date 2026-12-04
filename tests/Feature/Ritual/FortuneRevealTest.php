<?php

// Spec: .kiro/specs/fortune-reveal/requirements.md

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemValidator;
use App\Domain\Random\RandomSource;
use App\Support\RitualSession;
use Illuminate\Support\Facades\Route;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

beforeEach(fn () => cache()->store()->flush());

/** Start, draw stick $number and throw a divine yes. */
function confirmStick(int $number): void
{
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [$number, 10, 250]));
    test()->postJson('/ritual/start');
    test()->postJson('/ritual/draw');
    test()->postJson('/ritual/throw')->assertJson(['phase' => 'confirmed']);
}

it('REVL-REQ-001, REVL-REQ-002: returns the confirmed stick\'s poem with every field', function () {
    confirmStick(1);

    $this->getJson('/ritual/fortune')
        ->assertOk()
        ->assertExactJsonStructure(['number', 'ganzhi', 'label', 'lines', 'variants', 'grade' => ['zh', 'en'], 'verdict' => ['key', 'zh', 'en'], 'translation', 'explanation' => ['zh', 'en'], 'source', 'reviewed'])
        ->assertJson([
            'number' => 1, 'ganzhi' => '甲子', 'label' => '第一首',
            'lines' => ['日出便見風雲散', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安'],
            'grade' => ['zh' => '大吉', 'en' => 'Great Fortune'],
            'verdict' => ['key' => 'favorable', 'zh' => '吉', 'en' => 'Favorable'],
            'reviewed' => false,
        ])
        ->assertJsonCount(4, 'translation');
});

it('REVL-REQ-003: the number comes from the session, never from the request', function () {
    confirmStick(42);

    $this->getJson('/ritual/fortune?number=1&stick=1', ['X-Stick' => '1'])
        ->assertOk()
        ->assertJson(['number' => 42, 'grade' => ['zh' => '下下']]);
});

it('REVL-REQ-004: refuses with 409 and no poem content before a divine yes', function (array $actions, string $phase) {
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [3, 10, 10]));
    foreach ($actions as $action) {
        $this->postJson("/ritual/{$action}");
    }

    $response = $this->getJson('/ritual/fortune')->assertStatus(409)->assertJsonPath('state.phase', $phase);

    expect($response->getContent())->not->toContain('lines')->not->toContain('explanation')->not->toContain('勸君');
})->with([
    'idle' => [[], 'idle'],
    'meditating' => [['start'], 'meditating'],
    'drawn' => [['start', 'draw'], 'awaiting_throw'],
    'failed' => [['start', 'draw', 'throw'], 'failed'],
]);

it('REVL-REQ-005: for any action sequence the poem is available exactly when confirmed', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            $actions = [];
            for ($i = 0, $n = $rng->int(1, 15); $i < $n; $i++) {
                $actions[] = ['start', 'draw', 'draw', 'throw', 'throw', 'throw', 'leave'][$rng->int(0, 6)];
            }

            return [$actions, $rng->int(0, PHP_INT_MAX)];
        },
        function (array $actions, int $seed) {
            app()->instance(RandomSource::class, new SeededRandomSource($seed));
            foreach (Route::getRoutes()->getRoutes() as $route) {
                $route->flushController();
            }
            session()->flush();
            cache()->store()->flush();

            foreach ($actions as $action) {
                $this->postJson("/ritual/{$action}");
                $state = session(RitualSession::KEY) ?? ['phase' => 'idle', 'stick' => null];
                $fortune = $this->getJson('/ritual/fortune');

                $confirmed = $state['phase'] === 'confirmed';
                if ($confirmed !== ($fortune->status() === 200)) {
                    return false;
                }
                if ($confirmed && $fortune->json('number') !== $state['stick']) {
                    return false;
                }
                if (! $confirmed && ($fortune->status() !== 409 || str_contains((string) $fortune->getContent(), '"lines"'))) {
                    return false;
                }
            }

            return true;
        },
        runs: 60,
    );
});

it('REVL-REQ-006: an unpublished poem returns 404 without content', function () {
    $dir = tempDir();
    $data = json_decode(repoFile('resources/poems/liushi-jiazi.json'), true);
    $data['poems'][6] = [...$data['poems'][6], 'status' => 'draft', 'grade' => null, 'source' => null, 'reviewed' => false];
    file_put_contents("{$dir}/liushi-jiazi.json", json_encode($data, JSON_UNESCAPED_UNICODE));
    app()->instance(PoemCatalog::class, new PoemCatalog(new PoemValidator, $dir));

    confirmStick(7);
    $response = $this->getJson('/ritual/fortune')->assertNotFound()->assertJson(['error' => 'Poem 7 is not available yet.']);

    expect($response->getContent())->not->toContain('雲開月出');
});

it('REVL-REQ-007: the poem is never stored by shared caches', function () {
    confirmStick(2);

    expect($this->getJson('/ritual/fortune')->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
});

it('REVL-REQ-008: the route is named and throttled', function () {
    $route = Route::getRoutes()->getByName('ritual.fortune');

    expect($route->uri())->toBe('ritual/fortune')
        ->and($route->methods())->toContain('GET')
        ->and($route->gatherMiddleware())->toContain('throttle:ritual');
});
