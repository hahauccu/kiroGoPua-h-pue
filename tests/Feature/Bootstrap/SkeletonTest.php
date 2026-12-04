<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md

use Illuminate\Support\Facades\Schema;

it('BOOT-REQ-001: requires PHP ^8.2 and Laravel 12', function () {
    $require = repoJson('composer.json')['require'];

    expect($require['php'])->toBe('^8.2')
        ->and($require['laravel/framework'])->toStartWith('^12.');
});

it('BOOT-REQ-003: names the app Oracle Sticks with English locales', function () {
    expect(config('app.name'))->toBe('Oracle Sticks')
        ->and(config('app.locale'))->toBe('en')
        ->and(config('app.fallback_locale'))->toBe('en');

    expect(repoFile('.env.example'))
        ->toContain('APP_NAME="Oracle Sticks"')
        ->toMatch('/^APP_LOCALE=en$/m')
        ->toMatch('/^APP_FALLBACK_LOCALE=en$/m');
});

it('BOOT-REQ-006: runs tests against in-memory SQLite', function () {
    expect(repoFile('phpunit.xml'))
        ->toContain('<env name="DB_CONNECTION" value="sqlite"/>')
        ->toContain('<env name="DB_DATABASE" value=":memory:"/>');

    // DEPL-REQ-009: the mysql CI job overrides DB_CONNECTION on purpose to run the same suite on MySQL.
    if (config('database.default') === 'mysql') {
        return;
    }

    expect(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
});

it('BOOT-REQ-011: defaults local development to database/database.sqlite', function () {
    expect(repoFile('.env.example'))
        ->toMatch('/^DB_CONNECTION=sqlite$/m')
        ->not->toMatch('/^DB_DATABASE=/m');

    expect(repoFile('config/database.php'))
        ->toContain("env('DB_DATABASE', database_path('database.sqlite'))");
});

it('BOOT-REQ-012: runs every default migration on SQLite', function () {
    $this->artisan('migrate:fresh')->assertSuccessful();

    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeTrue();
});
