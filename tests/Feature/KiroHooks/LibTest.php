<?php

use Illuminate\Support\Facades\Process;

// Spec: .kiro/specs/kiro-automation/requirements.md

require_once repoPath('.kiro/hooks/bin/lib.php');

use function KiroHooks\logUsage;
use function KiroHooks\relativePath;

beforeEach(function () {
    $this->root = tempDir();
    putenv('KIRO_REPO_ROOT='.$this->root);
    putenv('KIRO_USAGE_LOG='.$this->root.'/.kiro/logs/usage.jsonl');
});

afterEach(function () {
    putenv('KIRO_REPO_ROOT');
    putenv('KIRO_USAGE_LOG');
});

function readLog(string $root): array
{
    return array_map(fn ($l) => json_decode($l, true), file($root.'/.kiro/logs/usage.jsonl', FILE_IGNORE_NEW_LINES));
}

it('KIRO-REQ-021: writes one JSON line with the fixed fields', function () {
    logUsage('h1', 'PostFileSave', 'pass', ['tool' => 'fs_write', 'path' => 'app/Foo.php', 'ms' => 12]);

    $line = readLog($this->root)[0];

    expect(array_keys($line))->toBe(['ts', 'hook', 'event', 'tool', 'path', 'outcome', 'ms'])
        ->and($line['ts'])->toMatch('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/')
        ->and($line)->toMatchArray(['hook' => 'h1', 'event' => 'PostFileSave', 'tool' => 'fs_write', 'path' => 'app/Foo.php', 'outcome' => 'pass', 'ms' => 12]);
});

it('KIRO-REQ-024: drops fields outside the allowed list', function () {
    logUsage('h1', 'UserPromptSubmit', 'pass', ['prompt' => 'secret words', 'content' => 'file body', 'tool_input' => ['text' => 'x']]);

    $raw = file_get_contents($this->root.'/.kiro/logs/usage.jsonl');

    expect($raw)->not->toContain('secret words')
        ->not->toContain('file body')
        ->and(array_keys(readLog($this->root)[0]))->toBe(['ts', 'hook', 'event', 'tool', 'path', 'outcome']);
});

it('KIRO-REQ-024: stores repository-relative paths and hides paths outside the repository', function () {
    mkdir($this->root.'/app', 0777, true);
    touch($this->root.'/app/Foo.php');

    expect(relativePath($this->root.'/app/Foo.php'))->toBe('app/Foo.php')
        ->and(relativePath('./app/Foo.php'))->toBe('app/Foo.php')
        ->and(relativePath('/Users/someone/elsewhere/notes.txt'))->toBe('(outside)')
        ->and(relativePath($this->root.'/app/New.php'))->toBe('app/New.php');

    logUsage('h1', 'PostFileSave', 'pass', ['path' => '/Users/someone/elsewhere/notes.txt']);

    expect(file_get_contents($this->root.'/.kiro/logs/usage.jsonl'))->not->toContain('/Users/')
        ->not->toContain('someone');
});

it('KIRO-REQ-026: tracks the usage log in git', function () {
    $result = Process::path(repoPath())->run(['git', 'ls-files', '--', '.kiro/logs/usage.jsonl']);

    expect(trim($result->output()))->toBe('.kiro/logs/usage.jsonl');
});
