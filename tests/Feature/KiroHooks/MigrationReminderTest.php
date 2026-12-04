<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — H4 migration-reminder

it('KIRO-REQ-020: reminds the agent about SQLite/MySQL, down() and a migrate test when a migration is created', function () {
    $hook = repoJson('.kiro/hooks/migration-reminder.json')['hooks'][0];

    expect($hook['trigger'])->toBe('PostFileCreate')
        ->and($hook['action']['type'])->toBe('agent')
        ->and($hook['action']['prompt'])->toContain('SQLite')->toContain('MySQL')->toContain('down()')->toContain('Pest test');

    $matches = fn (string $path) => preg_match('#'.$hook['matcher'].'#', $path) === 1;

    expect($matches('database/migrations/2026_12_04_000000_create_readings_table.php'))->toBeTrue()
        ->and($matches('/Users/x/repo/database/migrations/2026_create_readings_table.php'))->toBeTrue()
        ->and($matches('database/seeders/DatabaseSeeder.php'))->toBeFalse()
        ->and($matches('database/migrations/README.md'))->toBeFalse();
});
