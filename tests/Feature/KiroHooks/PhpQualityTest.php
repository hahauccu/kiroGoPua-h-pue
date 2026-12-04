<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — H1 php-quality

beforeEach(function () {
    $this->root = tempDir();
    foreach (['app/Services', 'routes', 'tests/Feature', 'tests/Unit', 'vendor/acme', 'storage/framework'] as $dir) {
        mkdir($this->root.'/'.$dir, 0777, true);
    }
    file_put_contents($this->root.'/app/Services/Dice.php', "<?php\n\nclass Dice {}\n");
    file_put_contents($this->root.'/app/Services/Lonely.php', "<?php\n\nclass Lonely {}\n");
    file_put_contents($this->root.'/routes/web.php', "<?php\n");
    file_put_contents($this->root.'/tests/Unit/DiceTest.php', "<?php\n\nit('rolls', fn () => expect(new Dice)->toBeObject());\n");
    file_put_contents($this->root.'/tests/Feature/DiceFlowTest.php', "<?php\n\n// uses Dice\n");
    file_put_contents($this->root.'/tests/Feature/OtherTest.php', "<?php\n\n// mentions Dicey and Paradice only\n");
    file_put_contents($this->root.'/vendor/acme/Lib.php', "<?php\n");
    file_put_contents($this->root.'/storage/framework/view.php', "<?php\n");
});

function dryRun(string $root, string $file): array
{
    $result = runHook('php-quality.php', $root, null, [$file], ['KIRO_HOOK_DRY_RUN' => '1']);
    expect($result['exit'])->toBe(0);

    return json_decode($result['out'], true) ?? [];
}

it('KIRO-REQ-009: runs Pint on the saved file', function () {
    expect(dryRun($this->root, 'app/Services/Dice.php')['pint'])->toBe(['vendor/bin/pint', '--test', 'app/Services/Dice.php']);
});

it('KIRO-REQ-009: accepts the path from the event JSON as well as the argument', function () {
    $result = runHook('php-quality.php', $this->root, ['tool_input' => ['path' => $this->root.'/app/Services/Dice.php']], [], ['KIRO_HOOK_DRY_RUN' => '1']);

    expect(json_decode($result['out'], true)['pint'][2] ?? null)->toBe('app/Services/Dice.php');
});

it('KIRO-REQ-010: runs a saved test file by itself', function () {
    expect(dryRun($this->root, 'tests/Unit/DiceTest.php')['pest'])->toBe(['vendor/bin/pest', 'tests/Unit/DiceTest.php']);
});

it('KIRO-REQ-010: runs the tests that mention the saved class', function () {
    expect(dryRun($this->root, 'app/Services/Dice.php')['pest'])
        ->toBe(['vendor/bin/pest', 'tests/Feature/DiceFlowTest.php', 'tests/Unit/DiceTest.php']);
});

it('KIRO-REQ-010: falls back to the whole suite when no test mentions the class', function () {
    expect(dryRun($this->root, 'app/Services/Lonely.php')['pest'])->toBe(['vendor/bin/pest']);
});

it('KIRO-REQ-012: skips files outside the checked directories', function (string $file) {
    $result = runHook('php-quality.php', $this->root, null, [$file]);

    expect($result['exit'])->toBe(0)
        ->and($result['out'])->toBe('')
        ->and($result['log'][0])->toMatchArray(['hook' => 'php-quality', 'outcome' => 'skip']);
})->with(['vendor/acme/Lib.php', 'storage/framework/view.php', 'resources/views/home.blade.php', 'app/Services/missing.php']);

it('KIRO-REQ-011: fails with the problems listed when Pint or tests fail', function () {
    // A real run against this repository: an unformatted file in a scratch directory under app/.
    $dir = repoPath('app/ZzHookProbe');
    mkdir($dir);
    file_put_contents($dir.'/Probe.php', "<?php\nclass  Probe{ }\n");

    try {
        $result = runHook('php-quality.php', repoPath(), null, ['app/ZzHookProbe/Probe.php'], ['KIRO_USAGE_LOG' => tempDir().'/usage.jsonl']);
    } finally {
        exec('rm -rf '.escapeshellarg($dir));
    }

    expect($result['exit'])->toBe(1)
        ->and($result['err'])->toContain('Pint: app/ZzHookProbe/Probe.php is not formatted');
})->group('slow');

it('KIRO-REQ-011: passes a formatted file whose related test passes', function () {
    $file = repoPath('tests/Unit/ZzHookProbeTest.php');
    file_put_contents($file, "<?php\n\nit('probe', function () {\n    expect(true)->toBeTrue();\n});\n");

    try {
        $result = runHook('php-quality.php', repoPath(), null, ['tests/Unit/ZzHookProbeTest.php'], ['KIRO_USAGE_LOG' => tempDir().'/usage.jsonl']);
    } finally {
        unlink($file);
    }

    expect($result['exit'])->toBe(0)
        ->and($result['out'])->toContain('passed Pint and 1 related test file(s)');
})->group('slow');

it('KIRO-REQ-007: logs an error and exits 0 without a path', function () {
    $result = runHook('php-quality.php', $this->root, 'garbage');

    expect($result['exit'])->toBe(0)
        ->and($result['log'][0]['outcome'])->toBe('error');
});
