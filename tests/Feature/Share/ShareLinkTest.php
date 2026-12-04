<?php

// Spec: .kiro/specs/share-link/requirements.md

use App\Domain\Random\RandomSource;
use App\Models\Reading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

uses(RefreshDatabase::class);

beforeEach(fn () => cache()->store()->flush());

/** Run start, draw, throw with a script so the round ends in a divine yes for $stick. */
function confirmRound(int $stick): void
{
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [$stick, 10, 250]));
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $route->flushController();
    }
    test()->postJson('/ritual/start');
    test()->postJson('/ritual/draw');
    test()->postJson('/ritual/throw')->assertJson(['phase' => 'confirmed']);
}

it('SHARE-REQ-002: creates a reading from the session and returns its link', function () {
    confirmRound(42);

    $response = $this->postJson('/ritual/share', ['name' => 'Mei'])->assertCreated()->assertJsonStructure(['id', 'url']);
    $reading = Reading::sole();

    expect($reading->stick_number)->toBe(42)
        ->and($reading->set)->toBe('liushi-jiazi')
        ->and($reading->name)->toBe('Mei')
        ->and($reading->confirmed_at->toIso8601String())->toBe(session('ritual')['confirmed_at'])
        ->and($response->json('url'))->toBe(url('/r/'.$reading->public_id));
});

it('SHARE-REQ-003: refuses to share before a divine yes', function (array $actions) {
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [3, 10, 10]));
    foreach ($actions as $action) {
        $this->postJson("/ritual/{$action}");
    }

    $this->postJson('/ritual/share', ['name' => 'Mei'])->assertStatus(409);

    expect(Reading::count())->toBe(0);
})->with([
    'idle' => [[]],
    'meditating' => [['start']],
    'drawn' => [['start', 'draw']],
    'failed' => [['start', 'draw', 'throw']],
]);

it('SHARE-REQ-004: fields other than name never change what is stored', function () {
    $forgeable = ['stick_number', 'stick', 'number', 'confirmed_at', 'set', 'public_id', 'id', 'created_at', 'phase'];
    $values = [1, 60, 0, -5, '2000-01-01T00:00:00Z', 'guanyin-100', '01ARZ3NDEKTSV4RRFFQ69G5FAV', true, ['x' => 1]];

    Property::forAll(
        function (SeededRandomSource $rng) use ($forgeable, $values) {
            $forged = [];
            foreach ($forgeable as $field) {
                if ($rng->int(0, 1) === 1) {
                    $forged[$field] = $values[$rng->int(0, count($values) - 1)];
                }
            }

            return [$rng->int(1, 60), $forged];
        },
        function (int $stick, array $forged) {
            $stored = function (array $extra) use ($stick): array {
                Reading::query()->delete();
                session()->flush();
                cache()->store()->flush();
                confirmRound($stick);
                test()->postJson('/ritual/share?'.http_build_query($extra), ['name' => 'Mei', ...$extra])->assertSuccessful();

                return Reading::sole()->only(['set', 'stick_number', 'name']);
            };

            return $stored([]) === $stored($forged) && $stored($forged)['stick_number'] === $stick;
        },
        runs: 40,
    );
});

it('SHARE-REQ-005: sharing the same round again keeps one record and updates the name', function () {
    confirmRound(8);

    $first = $this->postJson('/ritual/share', ['name' => 'Mei'])->assertCreated()->json('id');
    $second = $this->postJson('/ritual/share', ['name' => 'Ming'])->assertOk()->json('id');

    expect($second)->toBe($first)
        ->and(Reading::count())->toBe(1)
        ->and(Reading::sole()->name)->toBe('Ming');

    // A new confirmed round gets a new link.
    confirmRound(9);
    $third = $this->postJson('/ritual/share')->assertCreated()->json('id');
    expect($third)->not->toBe($first)->and(Reading::count())->toBe(2);
});

it('SHARE-REQ-006: name is optional, trimmed, stripped of control characters and at most 40 characters', function () {
    confirmRound(1);

    $this->postJson('/ritual/share')->assertCreated();
    expect(Reading::sole()->name)->toBeNull();

    $this->postJson('/ritual/share', ['name' => "  Mei\u{0000}\n Lin\t "])->assertOk();
    expect(Reading::sole()->name)->toBe('Mei Lin');

    $this->postJson('/ritual/share', ['name' => '   '])->assertOk();
    expect(Reading::sole()->name)->toBeNull();

    $this->postJson('/ritual/share', ['name' => str_repeat('籤', 41)])->assertStatus(422)->assertJsonValidationErrors('name');
    $this->postJson('/ritual/share', ['name' => str_repeat('籤', 40)])->assertOk();
});

it('SHARE-REQ-007: the public page shows the reading and its poem', function () {
    $this->withoutVite();
    confirmRound(1);
    $url = $this->postJson('/ritual/share', ['name' => 'Mei'])->json('url');

    $this->get($url)
        ->assertOk()
        ->assertSee('Mei')
        ->assertSee('Stick No. 1')
        ->assertSee('第一首')
        ->assertSee('甲子')
        ->assertSee('日出便見風雲散')
        ->assertSee('Great Fortune')
        ->assertSee('Favorable')
        ->assertSee('The sun rises; wind and clouds scatter.')
        ->assertSee(Reading::sole()->confirmed_at->format('Y-m-d H:i').' UTC');
});

it('SHARE-REQ-008: unknown or malformed ids return 404', function (string $id) {
    $this->get("/r/{$id}")->assertNotFound();
})->with(['01ARZ3NDEKTSV4RRFFQ69G5FAV', '1', 'not-a-ulid', '../ritual']);

it('SHARE-REQ-009: the page escapes the name', function () {
    $this->withoutVite();
    confirmRound(2);
    $url = $this->postJson('/ritual/share', ['name' => '<script>alert(1)</script>'])->json('url');

    $this->get($url)
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('SHARE-REQ-010: links use a 26-character ULID and never the numeric id', function () {
    $this->withoutVite();
    confirmRound(3);
    $response = $this->postJson('/ritual/share', ['name' => 'Mei']);
    $reading = Reading::sole();

    expect($response->json('id'))->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($response->json('url'))->not->toContain('/r/'.$reading->id)
        ->and($response->json())->not->toHaveKey('stick_number')
        ->and($reading->toArray())->not->toHaveKey('id');

    $this->get("/r/{$reading->id}")->assertNotFound();
});

it('SHARE-REQ-011: share is in the web group with CSRF, throttled and named', function () {
    $share = Route::getRoutes()->getByName('ritual.share');
    $show = Route::getRoutes()->getByName('readings.show');

    expect($share->methods())->toContain('POST')
        ->and($share->gatherMiddleware())->toContain('web')->toContain('throttle:ritual')
        ->and($show->uri())->toBe('r/{reading}');
});
