<?php

// Spec: .kiro/specs/share-link/requirements.md — SHARE-REQ-001
// Added because the migration-reminder hook (H4) asked for a migrate test when the migration was created.

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('SHARE-REQ-001: creates the readings table with portable columns and a unique public_id', function () {
    expect(Schema::hasTable('readings'))->toBeTrue()
        ->and(Schema::getColumnListing('readings'))->toEqualCanonicalizing(['id', 'public_id', 'set', 'stick_number', 'name', 'confirmed_at', 'created_at', 'updated_at']);

    $unique = collect(Schema::getIndexes('readings'))->first(fn (array $index) => $index['columns'] === ['public_id']);
    expect($unique)->not->toBeNull()->and($unique['unique'])->toBeTrue();

    $name = collect(Schema::getColumns('readings'))->firstWhere('name', 'name');
    expect($name['nullable'])->toBeTrue();
});

it('SHARE-REQ-001: down() removes the table and up() can run again', function () {
    $file = 'database/migrations/2026_12_04_000000_create_readings_table.php';

    Artisan::call('migrate:rollback', ['--path' => $file]);
    expect(Schema::hasTable('readings'))->toBeFalse();

    Artisan::call('migrate', ['--path' => $file]);
    expect(Schema::hasTable('readings'))->toBeTrue();
});

it('SHARE-REQ-001: the migration uses no enum, raw SQL or database-specific statements', function () {
    $source = repoFile('database/migrations/2026_12_04_000000_create_readings_table.php');

    expect($source)->not->toContain('enum(')
        ->not->toContain('DB::statement')
        ->not->toContain('DB::raw')
        ->not->toContain('->charset(')
        ->not->toContain('->collation(');
});
