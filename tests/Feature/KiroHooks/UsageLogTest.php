<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — H5 usage log and report

beforeEach(function () {
    $this->root = tempDir();
});

it('KIRO-REQ-021: logs write tools with their relative path', function () {
    $result = runHook('usage-log.php', $this->root, ['tool_name' => 'fs_write', 'tool_input' => ['path' => $this->root.'/app/Foo.php', 'text' => 'SECRET BODY']], ['tool']);

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0])->toMatchArray(['hook' => 'usage-log', 'event' => 'PostToolUse', 'tool' => 'fs_write', 'path' => 'app/Foo.php', 'outcome' => 'logged']);
});

it('KIRO-REQ-024: never logs shell commands or file contents', function () {
    runHook('usage-log.php', $this->root, ['tool_name' => 'execute_bash', 'tool_input' => ['command' => 'echo TOP-SECRET-TOKEN', 'cwd' => '/Users/victor/project']], ['tool']);
    runHook('usage-log.php', $this->root, ['tool_name' => 'str_replace', 'tool_input' => ['path' => 'app/A.php', 'oldStr' => 'OLD-SECRET', 'newStr' => 'NEW-SECRET']], ['tool']);

    $raw = file_get_contents($this->root.'/.kiro/logs/usage.jsonl');

    expect($raw)->not->toContain('SECRET')
        ->not->toContain('victor')
        ->not->toContain('/Users/');
});

it('KIRO-REQ-021: logs the end of an agent turn', function () {
    $result = runHook('usage-log.php', $this->root, ['hook_event_name' => 'Stop'], ['stop']);

    expect($result['log'][0])->toMatchArray(['event' => 'Stop', 'outcome' => 'logged']);
});

it('KIRO-REQ-022: runs composer lint and composer test after a spec task', function () {
    $result = runHook('usage-log.php', $this->root, null, ['task'], ['KIRO_HOOK_DRY_RUN' => '1']);

    expect(json_decode($result['out'], true))->toBe([
        'lint' => ['composer', 'lint', '--no-interaction'],
        'test' => ['composer', 'test', '--no-interaction'],
    ]);
});

it('KIRO-REQ-022: logs pass when the checks pass', function () {
    $checks = json_encode(['lint' => ['php', '-r', 'exit(0);'], 'test' => ['php', '-r', 'exit(0);']]);
    $result = runHook('usage-log.php', $this->root, null, ['task'], ['KIRO_TASK_CHECKS' => $checks]);

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0])->toMatchArray(['hook' => 'task-checks', 'event' => 'PostTaskExec', 'outcome' => 'pass', 'count' => 0]);
});

it('KIRO-REQ-022: exits 1 with the failures when a check fails', function () {
    $checks = json_encode(['lint' => ['php', '-r', 'exit(0);'], 'test' => ['php', '-r', 'fwrite(STDERR, "2 tests failed"); exit(1);']]);
    $result = runHook('usage-log.php', $this->root, null, ['task'], ['KIRO_TASK_CHECKS' => $checks]);

    expect($result['exit'])->toBe(1)
        ->and($result['err'])->toContain('test failed')->toContain('2 tests failed')
        ->and($result['log'][0])->toMatchArray(['outcome' => 'fail', 'count' => 1]);
});

it('KIRO-REQ-025: reports counts and rates from the log', function () {
    mkdir($this->root.'/.kiro/logs', 0777, true);
    $lines = [
        ['hook' => 'php-quality', 'outcome' => 'pass'], ['hook' => 'php-quality', 'outcome' => 'pass'],
        ['hook' => 'php-quality', 'outcome' => 'pass'], ['hook' => 'php-quality', 'outcome' => 'fail'],
        ['hook' => 'php-quality', 'outcome' => 'skip'],
        ['hook' => 'repo-guard', 'outcome' => 'block'], ['hook' => 'repo-guard', 'outcome' => 'allow'],
        ['hook' => 'spec-test-skeleton', 'outcome' => 'generated'],
        ['hook' => 'task-checks', 'outcome' => 'pass'], ['hook' => 'task-checks', 'outcome' => 'fail'],
        ['hook' => 'usage-log', 'outcome' => 'error'],
    ];
    file_put_contents($this->root.'/.kiro/logs/usage.jsonl', implode("\n", array_map(
        fn ($l, $i) => json_encode(['ts' => sprintf('2026-12-04T10:00:%02dZ', $i), 'event' => 'x', ...$l]),
        $lines,
        array_keys($lines),
    ))."\n");

    $json = json_decode(runHook('usage-report.php', $this->root, null, ['--json'])['out'], true);
    $text = runHook('usage-report.php', $this->root)['out'];

    expect($json['entries'])->toBe(11)
        ->and($json['php_quality'])->toBe(['checks' => 4, 'failed' => 1, 'failed_pct' => 25])
        ->and($json['repo_guard'])->toBe(['blocked' => 1, 'allowed' => 1])
        ->and($json['spec_test_skeleton'])->toBe(['generated' => 1])
        ->and($json['task_checks'])->toBe(['tasks' => 2, 'passed' => 1, 'passed_pct' => 50])
        ->and($json['errors'])->toBe(1)
        ->and($json['period'])->toBe(['from' => '2026-12-04T10:00:00Z', 'to' => '2026-12-04T10:00:10Z'])
        ->and($text)->toContain('php-quality: 4 checks, 1 failed (25%)')
        ->toContain('repo-guard: 1 blocked');
});

it('KIRO-REQ-025: handles an empty log', function () {
    $json = json_decode(runHook('usage-report.php', $this->root, null, ['--json'])['out'], true);

    expect($json['entries'])->toBe(0)
        ->and($json['php_quality']['failed_pct'])->toBeNull();
});

it('KIRO-REQ-007: logs an error for an unknown mode or unreadable event', function () {
    expect(runHook('usage-log.php', $this->root, null, ['nonsense'])['log'][0]['outcome'])->toBe('error');
    expect(runHook('usage-log.php', $this->root, 'not json', ['tool'])['log'][1]['outcome'])->toBe('error');
});
