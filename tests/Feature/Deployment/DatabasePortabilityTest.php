<?php

// Spec: .kiro/specs/deployment/requirements.md
// The mysql CI job runs this file (and the whole suite) on MySQL 8.4; locally it runs on SQLite.

use App\Domain\Random\RandomSource;
use App\Models\Reading;
use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

uses(RefreshDatabase::class);

/** Every table the migrations create. */
const DEPL_TABLES = ['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'readings'];

/** Start, draw and throw with a fixed script so the round ends in a divine yes for $stick. */
function deplConfirm(int $stick): void
{
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [$stick, 10, 250]));
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $route->flushController();
    }
    test()->postJson('/ritual/start')->assertOk()->assertJson(['phase' => 'meditating']);
    test()->postJson('/ritual/draw')->assertOk()->assertJson(['phase' => 'awaiting_throw']);
    test()->postJson('/ritual/throw')->assertOk()->assertJson(['phase' => 'confirmed']);
}

it('DEPL-REQ-009: every migration goes up, all the way down, and up again on the current connection', function () {
    foreach (DEPL_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} exists after migrate");
    }

    expect(Artisan::call('migrate:reset', ['--force' => true]))->toBe(0);
    foreach (DEPL_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeFalse("{$table} is dropped by migrate:reset");
    }
    expect(DB::table('migrations')->count())->toBe(0);

    expect(Artisan::call('migrate', ['--force' => true]))->toBe(0);
    foreach (DEPL_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} is back after migrate");
    }
    expect(Artisan::call('migrate:status'))->toBe(0)
        ->and(Artisan::output())->not->toContain('Pending');
});

it('DEPL-REQ-010: a whole round works with database sessions and cache and leaves rows in sessions, cache and readings', function () {
    config(['session.driver' => 'database', 'cache.default' => 'database', 'cache.limiter' => null]);
    // The rate limiter was built with the test cache store during boot; rebuild it on the database store.
    app()->forgetInstance(RateLimiter::class);
    RateLimiterFacade::clearResolvedInstance(RateLimiter::class);
    (new AppServiceProvider(app()))->boot();

    deplConfirm(17);
    $this->getJson('/ritual/fortune')->assertOk()->assertJson(['number' => 17]);
    $url = $this->postJson('/ritual/share', ['name' => 'Mei'])->assertCreated()->json('url');
    $this->withoutVite()->get($url)->assertOk()->assertSee('Mei');

    expect(DB::table('sessions')->count())->toBeGreaterThan(0)
        ->and(DB::table('cache')->count())->toBeGreaterThan(0)
        ->and(DB::table('readings')->count())->toBe(1)
        ->and(Reading::sole()->stick_number)->toBe(17);
});

it('DEPL-REQ-011: for any 1-40 character name with CJK and emoji, the database keeps it exactly and the page shows it', function () {
    $this->withoutVite();
    deplConfirm(3);
    $first = true;

    Property::forAll(
        function (SeededRandomSource $rng) {
            $length = $rng->int(1, 40);
            $name = '';
            for ($i = 0; $i < $length; $i++) {
                $kind = $rng->int(0, 9);
                $name .= match (true) {
                    // An inner space only, never first or last (SHARE-REQ-006 trims the ends).
                    $kind === 0 && $i > 0 && $i < $length - 1 => ' ',
                    $kind <= 3 => chr($rng->int(0, 1) === 0 ? $rng->int(65, 90) : $rng->int(97, 122)),
                    $kind <= 6 => mb_chr($rng->int(0x4E00, 0x9FA5), 'UTF-8'),
                    default => mb_chr($rng->int(0x1F300, 0x1F5FF), 'UTF-8'),
                };
            }

            return [$name];
        },
        function (string $name) use (&$first) {
            cache()->store()->flush(); // stay under throttle:ritual
            // The first share creates the reading; later shares of the same round rename it (SHARE-REQ-005).
            $url = $this->postJson('/ritual/share', ['name' => $name])->assertStatus($first ? 201 : 200)->json('url');
            $first = false;

            expect(mb_strlen($name))->toBeLessThanOrEqual(40)
                ->and(Reading::sole()->name)->toBe($name)
                ->and(DB::table('readings')->value('name'))->toBe($name);

            $this->get($url)->assertOk()->assertSee($name);
        },
        runs: 30,
    );
});
