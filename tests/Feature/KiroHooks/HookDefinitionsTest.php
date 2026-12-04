<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — hook definitions

const KIRO_IDE_TRIGGERS = [
    'SessionStart', 'Stop', 'UserPromptSubmit', 'PreTaskExec', 'PostTaskExec',
    'PreToolUse', 'PostToolUse', 'PostFileCreate', 'PostFileSave', 'PostFileDelete',
];

function hookDefinitions(): array
{
    $hooks = [];
    foreach (glob(repoPath('.kiro/hooks/*.json')) as $file) {
        $definition = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($definition['hooks'] ?? [] as $hook) {
            $hooks[] = ['file' => basename($file), 'version' => $definition['version'] ?? null, ...$hook];
        }
    }

    return $hooks;
}

it('KIRO-REQ-006: defines H1-H5 in the Kiro v1 format with unique names', function () {
    $hooks = hookDefinitions();
    $names = array_column($hooks, 'name');

    expect($names)->toContain('php-quality', 'repo-guard', 'spec-test-skeleton', 'migration-reminder', 'usage-log-write', 'usage-log-shell', 'usage-log-stop', 'task-checks')
        ->and($names)->toHaveCount(count(array_unique($names)));

    foreach ($hooks as $hook) {
        expect($hook['version'])->toBe('v1', $hook['file'])
            ->and($hook['trigger'])->toBeIn(KIRO_IDE_TRIGGERS, $hook['name'])
            ->and($hook['action']['type'])->toBeIn(['command', 'agent'], $hook['name']);

        if (isset($hook['matcher'])) {
            // Selectors such as "write" are plain words, so every matcher must compile as a regex.
            expect(@preg_match('#'.$hook['matcher'].'#', ''))->not->toBeFalse("{$hook['name']} matcher is not a valid regex");
        }
    }
});

it('KIRO-REQ-006: points every command hook at an existing PHP script in .kiro/hooks/bin', function () {
    foreach (array_filter(hookDefinitions(), fn ($h) => $h['action']['type'] === 'command') as $hook) {
        expect($hook['action']['command'])->toMatch('#^php \.kiro/hooks/bin/[a-z-]+\.php( .*)?$#', $hook['name']);

        $script = explode(' ', $hook['action']['command'])[1];
        expect(file_exists(repoPath($script)))->toBeTrue("{$hook['name']}: {$script} is missing");

        exec('php -l '.escapeshellarg(repoPath($script)), $output, $code);
        expect($code)->toBe(0, "{$script} has a syntax error");
    }
});

it('KIRO-REQ-007: every hook script exits 0 and logs an error on garbage input', function (string $script, array $args) {
    $root = tempDir();
    $result = runHook($script, $root, '{not json', $args, ['KIRO_HOOK_DRY_RUN' => '1']);

    expect($result['exit'])->toBe(0)
        ->and(array_column($result['log'], 'outcome'))->toContain('error');
})->with([
    'php-quality' => ['php-quality.php', []],
    'repo-guard' => ['repo-guard.php', []],
    'spec-test-skeleton' => ['spec-test-skeleton.php', []],
    'usage-log tool' => ['usage-log.php', ['tool']],
]);

it('KIRO-REQ-008: every hook script has a Pest test that runs it', function () {
    $tested = implode("\n", array_map('file_get_contents', glob(repoPath('tests/Feature/KiroHooks/*Test.php'))));

    foreach (glob(repoPath('.kiro/hooks/bin/*.php')) as $script) {
        $name = basename($script);
        if ($name === 'lib.php') {
            expect($tested)->toContain('lib.php');

            continue;
        }
        expect($tested)->toContain("'{$name}'");
    }
});
