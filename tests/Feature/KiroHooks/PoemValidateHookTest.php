<?php

// Spec: .kiro/specs/poem-catalog/requirements.md — H6 poem-validate (POEM-REQ-010)

it('POEM-REQ-010: validates the saved poem set with artisan', function () {
    $result = runHook('poem-validate.php', tempDir(), null, ['resources/poems/liushi-jiazi.json'], ['KIRO_HOOK_DRY_RUN' => '1']);

    expect(json_decode($result['out'], true))->toBe(['php', 'artisan', 'poems:validate', 'liushi-jiazi', '--no-interaction']);
});

it('POEM-REQ-010: passes and logs on the real poem file', function () {
    $log = tempDir().'/usage.jsonl';
    $result = runHook('poem-validate.php', repoPath(), null, ['resources/poems/liushi-jiazi.json'], ['KIRO_USAGE_LOG' => $log]);
    $line = json_decode(trim(file_get_contents($log)), true);

    expect($result['exit'])->toBe(0)
        ->and($line)->toMatchArray(['hook' => 'poem-validate', 'outcome' => 'pass', 'path' => 'resources/poems/liushi-jiazi.json']);
})->group('slow');

it('POEM-REQ-010: skips files outside resources/poems', function () {
    $result = runHook('poem-validate.php', tempDir(), null, ['resources/views/home.blade.php']);

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('skip');
});

it('POEM-REQ-010: the hook is defined for poem JSON files', function () {
    $hook = repoJson('.kiro/hooks/poem-validate.json')['hooks'][0];

    expect($hook)->toMatchArray(['name' => 'poem-validate', 'trigger' => 'PostFileSave'])
        ->and(preg_match('#'.$hook['matcher'].'#', 'resources/poems/liushi-jiazi.json'))->toBe(1)
        ->and(preg_match('#'.$hook['matcher'].'#', 'resources/poems/notes.md'))->toBe(0);
});
