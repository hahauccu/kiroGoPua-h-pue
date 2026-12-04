<?php

// Spec: .kiro/specs/kiro-automation/requirements.md — steering

/** Front matter of a steering file as key => raw value. */
function frontMatter(string $file): array
{
    preg_match('/\A---\n(.*?)\n---\n/s', repoFile($file), $m);
    expect($m)->not->toBeEmpty("{$file} must start with front matter");

    $values = [];
    foreach (explode("\n", $m[1]) as $line) {
        [$key, $value] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
        $values[$key] = $value;
    }

    return $values;
}

it('KIRO-REQ-001: ritual-rules is always loaded and holds the ritual numbers and copy', function () {
    expect(frontMatter('.kiro/steering/ritual-rules.md')['inclusion'])->toBe('always');

    expect(repoFile('.kiro/steering/ritual-rules.md'))
        ->toContain('199 : 199 : 2')
        ->toContain('3 次')
        ->toContain('不消耗抽籤次數')
        ->toContain('The gods say OK.')->toContain('The gods laugh.')->toContain('The gods say no.')->toContain('The gods are here.')
        ->toContain('伺服器');
});

it('KIRO-REQ-002: laravel-conventions loads for app, routes, database, tests and config', function () {
    $front = frontMatter('.kiro/steering/laravel-conventions.md');

    expect($front['inclusion'])->toBe('fileMatch')
        ->and(json_decode($front['fileMatchPattern'], true))->toBe(['app/**', 'routes/**', 'database/**', 'tests/**', 'config/**']);
});

it('KIRO-REQ-003: poem-format loads for poem data and states the poem rules', function () {
    $front = frontMatter('.kiro/steering/poem-format.md');

    expect($front['inclusion'])->toBe('fileMatch')
        ->and(json_decode($front['fileMatchPattern'], true))->toBe(['resources/poems/**']);

    expect(repoFile('.kiro/steering/poem-format.md'))
        ->toContain('60 首')->toContain('四句')->toContain('七字')
        ->toContain('子、寅、辰、午、申、戌')->toContain('丑、卯、巳、未、酉、亥')
        ->toContain('公有領域');
});

it('KIRO-REQ-004: each new steering file has never-do rules with wrong and right examples and what enforces them', function (string $file) {
    $content = repoFile($file);
    $section = substr($content, (int) strpos($content, '## 永遠不要'));
    $rules = preg_match_all('/^### \d+\. 永遠不要/m', $section);

    expect($content)->toContain('## 永遠不要')
        ->and($rules)->toBeGreaterThanOrEqual(3)
        ->and(substr_count($section, '錯誤'))->toBeGreaterThanOrEqual($rules)
        ->and(substr_count($section, '正確'))->toBeGreaterThanOrEqual($rules)
        ->and(substr_count($section, '擋下它的：'))->toBe($rules);
})->with(['.kiro/steering/ritual-rules.md', '.kiro/steering/laravel-conventions.md', '.kiro/steering/poem-format.md']);

it('KIRO-REQ-005: structure.md is included manually', function () {
    expect(frontMatter('.kiro/steering/structure.md')['inclusion'])->toBe('manual');
});

it('KIRO-REQ-027: project rules say spec tasks run through Kiro from rng-engine on', function () {
    expect(repoFile('.kiro/steering/project-rules.md'))
        ->toContain('從 rng-engine spec')
        ->toContain('Start task')
        ->toContain('PostTaskExec');
});
