<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — H2 repo-guard

beforeEach(function () {
    $this->root = tempDir();
    mkdir($this->root.'/.kiro/steering', 0777, true);
    file_put_contents($this->root.'/.kiro/steering/product.md', "# product\n");
});

function guardEvent(string $tool, string $path, array $input): array
{
    return ['hook_event_name' => 'PreToolUse', 'tool_name' => $tool, 'tool_input' => ['path' => $path, ...$input]];
}

it('KIRO-REQ-013: blocks writes to .env files', function (string $file) {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', $file, ['text' => 'APP_KEY=x']));

    expect($result['exit'])->toBe(2)
        ->and($result['err'])->toContain('blocked writing')
        ->and($result['log'][0])->toMatchArray(['hook' => 'repo-guard', 'outcome' => 'block', 'tool' => 'fs_write']);
})->with(['.env', '.env.production', 'config/.env.local']);

it('KIRO-REQ-013: allows writing .env.example', function () {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', '.env.example', ['text' => 'APP_KEY=']));

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('allow');
});

it('KIRO-REQ-014: blocks a .gitignore that would ignore .kiro', function (string $content) {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', '.gitignore', ['text' => $content]));

    expect($result['exit'])->toBe(2)
        ->and($result['err'])->toContain('.kiro/');
})->with([
    'whole directory' => "/vendor\n.kiro/\n",
    'markdown files' => "*.md\n",
    'log files' => "*.log\n",
    'settings' => ".kiro/settings/\n",
]);

it('KIRO-REQ-014: allows a .gitignore that re-includes .kiro', function () {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', '.gitignore', ['text' => "*.log\n*.md\n!/.kiro/\n!/.kiro/**\n"]));

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('allow');
});

it('KIRO-REQ-014: checks the content after a str_replace edit', function () {
    file_put_contents($this->root.'/.gitignore', "/vendor\n/node_modules\n");

    $bad = runHook('repo-guard.php', $this->root, guardEvent('str_replace', '.gitignore', ['oldStr' => '/node_modules', 'newStr' => "/node_modules\n.kiro"]));
    $good = runHook('repo-guard.php', $this->root, guardEvent('str_replace', '.gitignore', ['oldStr' => '/node_modules', 'newStr' => "/node_modules\n/public/hot"]));

    expect($bad['exit'])->toBe(2)
        ->and($good['exit'])->toBe(0);
});

it('KIRO-REQ-014: ignores .gitignore files that cannot affect .kiro', function () {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', 'storage/logs/.gitignore', ['text' => "*\n"]));

    expect($result['exit'])->toBe(0);
});

it('KIRO-REQ-015: allows ordinary writes', function (string $file) {
    $result = runHook('repo-guard.php', $this->root, guardEvent('fs_write', $file, ['text' => '<?php']));

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0])->toMatchArray(['outcome' => 'allow', 'path' => $file]);
})->with(['app/Models/User.php', '.kiro/steering/new.md', 'environment.md']);

it('KIRO-REQ-007: allows and logs an error when the event is unreadable', function (?string $stdin) {
    $result = runHook('repo-guard.php', $this->root, $stdin);

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('error');
})->with(['empty' => '', 'not json' => 'nope', 'no path' => '{"tool_name":"fs_write","tool_input":{}}']);
