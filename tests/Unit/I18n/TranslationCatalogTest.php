<?php

// Spec: .kiro/specs/i18n/requirements.md

use Illuminate\Support\Arr;

/** @return array<string, mixed> */
function uiCatalog(string $locale): array
{
    return require repoPath("lang/{$locale}/ui.php");
}

/** @return list<string> */
function placeholders(string $text): array
{
    preg_match_all('/:([a-z_]+)/', $text, $m);
    $names = array_values(array_unique($m[1]));
    sort($names);

    return $names;
}

/**
 * Rows of the first Markdown table after a heading, keyed by the first cell.
 *
 * @return array<string, list<string>>
 */
function markdownTable(string $markdown, string $heading): array
{
    $section = substr($markdown, strpos($markdown, $heading));
    $rows = [];
    foreach (explode("\n", $section) as $line) {
        if (! str_starts_with($line, '|')) {
            if ($rows !== []) {
                break;
            }

            continue;
        }
        $cells = array_map('trim', explode('|', trim($line, ' |')));
        if (preg_match('/^-+$/', $cells[0]) !== 1) {
            $rows[$cells[0]] = array_slice($cells, 1);
        }
    }

    return $rows;
}

const OUTCOME_KEYS = ['聖筊' => 'sheng', '笑筊' => 'xiao', '陰筊' => 'yin', '立筊' => 'li'];

it('I18N-REQ-005: en and zh_TW have the same keys, non-empty strings and the same placeholders', function () {
    $en = Arr::dot(uiCatalog('en'));
    $zh = Arr::dot(uiCatalog('zh_TW'));

    expect(array_keys($zh))->toEqualCanonicalizing(array_keys($en))
        ->and(count($en))->toBeGreaterThan(40);

    foreach ($en as $key => $text) {
        expect($text)->toBeString()->not->toBe('', "en {$key}")
            ->and($zh[$key])->toBeString()->not->toBe('', "zh_TW {$key}")
            ->and(placeholders($zh[$key]))->toBe(placeholders($text), "placeholders of {$key}");
    }
});

it('I18N-REQ-006: outcome titles match the ritual-rules copy table', function () {
    $rules = markdownTable(repoFile('.kiro/steering/ritual-rules.md'), '## 文案');
    $en = uiCatalog('en');
    $zh = uiCatalog('zh_TW');

    expect(array_keys($rules))->toContain('聖筊', '笑筊', '陰筊', '立筊');
    foreach (OUTCOME_KEYS as $name => $key) {
        expect($en['outcome'][$key]['title'])->toBe($rules[$name][0])
            ->and($zh['outcome'][$key]['title'])->toBe($rules[$name][1]);
    }
});

it('I18N-REQ-006: outcome descriptions match the approved Q25 copy', function () {
    $q25 = markdownTable(
        repoFile('aidlc/spaces/default/intents/261204-oracle-sticks-scope/ideation/intent-capture/intent-capture-questions.md'),
        '## Q25.',
    );
    $en = uiCatalog('en');
    $zh = uiCatalog('zh_TW');

    foreach (OUTCOME_KEYS as $name => $key) {
        expect($en['outcome'][$key]['title'])->toBe($q25[$name][0])
            ->and($en['outcome'][$key]['body'])->toBe($q25[$name][1])
            ->and($zh['outcome'][$key]['title'])->toBe($q25[$name][2])
            ->and($zh['outcome'][$key]['body'])->toBe($q25[$name][3]);
    }
});

it('I18N-REQ-006: the exhausted screen says 今日緣分未到 and 建議明天再來, with only a retry action', function () {
    $zh = uiCatalog('zh_TW')['exhausted'];
    $en = uiCatalog('en')['exhausted'];

    expect($zh['title'].$zh['body'])->toContain('今日緣分未到')->toContain('建議明天再來')
        ->and($zh['retry'])->toBe('重試')
        ->and($en['body'])->toContain('tomorrow')
        ->and($en['retry'])->toBe('Retry')
        ->and(array_keys($en))->toBe(['title', 'body', 'retry']);
});

/** @return list<string> files whose text calls the gods "God" */
function singularGodFiles(): array
{
    $hits = [];
    foreach (['lang/en', 'resources/views', 'resources/js'] as $dir) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(repoPath($dir), FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isFile() && preg_match('/\bGod\b/', (string) file_get_contents($file->getPathname())) === 1) {
                $hits[] = $file->getPathname();
            }
        }
    }

    return $hits;
}

it('I18N-REQ-007: English copy never calls the gods "God"', function () {
    expect(singularGodFiles())->toBe([]);
});

it('I18N-REQ-007: the check catches singular God and allows "The gods"', function (string $text, bool $caught) {
    expect(preg_match('/\bGod\b/', $text) === 1)->toBe($caught);
})->with([
    ['God says OK.', true],
    ['May God’s will be done', true],
    ['The gods say OK.', false],
    ['Gods and spirits', false],
    ['godsend', false],
]);
