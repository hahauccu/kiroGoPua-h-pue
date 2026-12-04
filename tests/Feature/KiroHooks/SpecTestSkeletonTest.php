<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — H3 spec-test-skeleton

beforeEach(function () {
    $this->root = tempDir();
    mkdir($this->root.'/.kiro/specs/demo-spec', 0777, true);
    mkdir($this->root.'/tests/Feature', 0777, true);

    file_put_contents($this->root.'/.kiro/specs/demo-spec/requirements.md', <<<'MD'
        # Requirements

        1. `DEMO-REQ-001` THE system SHALL roll a die.
        2. `DEMO-REQ-002` WHEN the user's die lands, THE system SHALL show the face.
        3. `DEMO-REQ-003` THE system SHALL NOT use `rand()`.
        MD);
    file_put_contents($this->root.'/tests/Feature/DieTest.php', "<?php\n\nit('DEMO-REQ-001: rolls', fn () => true);\n");

    $this->pending = $this->root.'/tests/Feature/Pending/DemoSpecPendingTest.php';
});

function skeleton(string $root, string $spec = 'demo-spec'): array
{
    return runHook('spec-test-skeleton.php', $root, null, [".kiro/specs/{$spec}/requirements.md"]);
}

it('KIRO-REQ-016/017: writes a todo test for each requirement without a test', function () {
    $result = skeleton($this->root);
    $content = file_get_contents($this->pending);

    expect($result['exit'])->toBe(0)
        ->and($content)->not->toContain('DEMO-REQ-001')
        ->toContain("it('DEMO-REQ-002: WHEN the user\\'s die lands, THE system SHALL show the face.')->todo();")
        ->toContain("it('DEMO-REQ-003: THE system SHALL NOT use rand().')->todo();")
        ->and($result['log'][0])->toMatchArray(['hook' => 'spec-test-skeleton', 'outcome' => 'generated', 'count' => 2]);

    // The generated file is valid PHP.
    exec('php -l '.escapeshellarg($this->pending), $output, $code);
    expect($code)->toBe(0);
});

it('KIRO-REQ-018: removes the pending file once every requirement has a test', function () {
    skeleton($this->root);
    file_put_contents($this->root.'/tests/Feature/MoreTest.php', "<?php\n// DEMO-REQ-002 and DEMO-REQ-003\n");

    $result = skeleton($this->root);

    expect(file_exists($this->pending))->toBeFalse()
        ->and($result['log'][1])->toMatchArray(['outcome' => 'skip', 'count' => 0]);
});

it('KIRO-REQ-018: does not count the pending file itself as coverage', function () {
    skeleton($this->root);
    skeleton($this->root);

    expect(file_get_contents($this->pending))->toContain('DEMO-REQ-002');
});

it('KIRO-REQ-019: produces the same file when run twice', function () {
    skeleton($this->root);
    $first = file_get_contents($this->pending);
    skeleton($this->root);

    expect(file_get_contents($this->pending))->toBe($first);
});

it('KIRO-REQ-017: keeps Chinese text whole, including characters that contain byte 0x85', function () {
    // 者 is E8 80 85; without the /u flag, \R treats 0x85 as a line break and cuts the text.
    file_put_contents($this->root.'/.kiro/specs/demo-spec/requirements.md', "1. `DEMO-REQ-009` WHEN 開發者執行匯入指令, THE 系統 SHALL 寫入籤詩檔。\n");

    skeleton($this->root);

    expect(file_get_contents($this->pending))->toContain("it('DEMO-REQ-009: WHEN 開發者執行匯入指令, THE 系統 SHALL 寫入籤詩檔。')->todo();");
});

it('KIRO-REQ-016: ignores files that are not spec requirements', function (string $file) {
    $result = runHook('spec-test-skeleton.php', $this->root, null, [$file]);

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('skip')
        ->and(is_dir($this->root.'/tests/Feature/Pending'))->toBeFalse();
})->with(['.kiro/specs/demo-spec/tasks.md', 'docs/requirements.md', '.kiro/specs/missing/requirements.md']);

it('KIRO-REQ-007: logs an error and exits 0 without a path', function () {
    $result = runHook('spec-test-skeleton.php', $this->root, '{}');

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('error');
});
