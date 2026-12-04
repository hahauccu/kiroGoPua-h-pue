<?php

// Spec: .kiro/specs/poem-content/requirements.md

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemFile;
use App\Domain\Poems\PoemValidator;
use App\Domain\Ritual\Stick;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

/** A scratch copy of the poem directory with poem 1 published and the rest pending. */
function scratchPoems(): string
{
    $dir = tempDir();
    $data = json_decode(repoFile('resources/poems/liushi-jiazi.json'), true);
    foreach ($data['poems'] as $i => $poem) {
        if ($poem['number'] !== 1) {
            $data['poems'][$i] = ['number' => $poem['number'], 'ganzhi' => $poem['ganzhi'], 'status' => 'pending', 'grade' => null, 'lines' => null, 'translation' => null, 'explanation' => null, 'source' => null, 'reviewed' => false];
        }
    }
    file_put_contents("{$dir}/liushi-jiazi.json", json_encode($data, JSON_UNESCAPED_UNICODE));
    app()->instance(PoemFile::class, new PoemFile(new PoemValidator, $dir));

    return $dir;
}

function importFile(array $entries): string
{
    $file = tempDir().'/import.json';
    file_put_contents($file, json_encode($entries, JSON_UNESCAPED_UNICODE));

    return $file;
}

function line(SeededRandomSource $rng): string
{
    $chars = ['日', '月', '風', '雲', '山', '水', '春', '秋', '花', '明'];

    return implode('', array_map(fn () => $chars[$rng->int(0, 9)], range(1, 7)));
}

it('CONT-REQ-001: imports lines and variants as drafts', function () {
    $dir = scratchPoems();
    $file = importFile([['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃'], 'variants' => ['看看欲吐百花開']]]);

    $this->artisan('poems:import-lines', ['file' => $file])->assertSuccessful();
    $poem = json_decode(file_get_contents("{$dir}/liushi-jiazi.json"), true)['poems'][1];

    expect($poem)->toMatchArray(['status' => 'draft', 'reviewed' => false, 'variants' => ['看看欲吐百花開']])
        ->and($poem['lines'][0])->toBe('於今此景正當時');
});

it('CONT-REQ-002: rejects the whole import when any entry is wrong', function (array $entry) {
    $dir = scratchPoems();
    $before = file_get_contents("{$dir}/liushi-jiazi.json");
    $good = ['number' => 3, 'ganzhi' => '甲辰', 'lines' => ['勸君把定心莫虛', '天註衣祿自有餘', '和合重重常吉慶', '時來終遇得明珠']];

    $this->artisan('poems:import-lines', ['file' => importFile([$good, $entry])])->assertFailed();

    expect(file_get_contents("{$dir}/liushi-jiazi.json"))->toBe($before);
})->with([
    'wrong ganzhi' => [['number' => 2, 'ganzhi' => '乙丑', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']]],
    'short line' => [['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']]],
    'number 61' => [['number' => 61, 'ganzhi' => '甲子', 'lines' => []]],
    'duplicate' => [['number' => 3, 'ganzhi' => '甲辰', 'lines' => ['勸君把定心莫虛', '天註衣祿自有餘', '和合重重常吉慶', '時來終遇得明珠']]],
]);

it('CONT-REQ-003: never changes a published poem', function () {
    $dir = scratchPoems();
    $file = importFile([['number' => 1, 'ganzhi' => '甲子', 'lines' => ['日日日日日日日', '月月月月月月月', '風風風風風風風', '雲雲雲雲雲雲雲']]]);

    $this->artisan('poems:import-lines', ['file' => $file])->assertSuccessful()->expectsOutputToContain('kept 1 published');

    expect(json_decode(file_get_contents("{$dir}/liushi-jiazi.json"), true)['poems'][0]['lines'][0])->toBe('日出便見風雲散');
});

it('CONT-REQ-013: imports source and the chosen grade field, also for published poems', function () {
    $dir = scratchPoems();
    $file = importFile([
        ['number' => 1, 'ganzhi' => '甲子', 'lines' => ['日日日日日日日', '月月月月月月月', '風風風風風風風', '雲雲雲雲雲雲雲'], 'level_spiritfile' => '大吉', 'source' => '好廟網整理版'],
        ['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃'], 'level_spiritfile' => '上吉', 'source' => '好廟網整理版'],
    ]);

    $this->artisan('poems:import-lines', ['file' => $file, '--grade-field' => 'level_spiritfile'])->assertSuccessful();
    $poems = json_decode(file_get_contents("{$dir}/liushi-jiazi.json"), true)['poems'];

    expect($poems[0])->toMatchArray(['grade' => '大吉', 'source' => '好廟網整理版', 'status' => 'published'])
        ->and($poems[0]['lines'][0])->toBe('日出便見風雲散')
        ->and($poems[1])->toMatchArray(['grade' => '上吉', 'source' => '好廟網整理版', 'status' => 'draft']);
});

it('CONT-REQ-013: rejects the whole import when a grade is unknown', function () {
    $dir = scratchPoems();
    $before = file_get_contents("{$dir}/liushi-jiazi.json");
    $file = importFile([['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃'], 'level_jianan' => '中下']]);

    $this->artisan('poems:import-lines', ['file' => $file, '--grade-field' => 'level_jianan'])
        ->assertFailed()
        ->expectsOutputToContain('is not a known grade');

    expect(file_get_contents("{$dir}/liushi-jiazi.json"))->toBe($before);
});

it('CONT-REQ-014: publishes only complete drafts and keeps them unreviewed', function () {
    $dir = scratchPoems();
    $lines = ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃'];
    $this->artisan('poems:import-lines', ['file' => importFile([
        ['number' => 2, 'ganzhi' => '甲寅', 'lines' => $lines, 'level' => '上吉', 'source' => 'src'],
        ['number' => 3, 'ganzhi' => '甲辰', 'lines' => $lines, 'level' => '中吉', 'source' => 'src'],
    ]), '--grade-field' => 'level']);
    $batch = tempDir().'/batch.json';
    file_put_contents($batch, json_encode(['set' => 'liushi-jiazi', 'poems' => [['number' => 2, 'translation' => ['en' => ['a', 'b', 'c', 'd']], 'explanation' => ['zh' => '解', 'en' => 'x']]]]));
    $this->artisan('poems:merge-translations', ['file' => $batch])->assertSuccessful();

    $this->artisan('poems:publish')->assertSuccessful()->expectsOutputToContain('published 1 poem(s)');
    $poems = json_decode(file_get_contents("{$dir}/liushi-jiazi.json"), true)['poems'];

    expect($poems[1])->toMatchArray(['status' => 'published', 'reviewed' => false])
        ->and($poems[2]['status'])->toBe('draft');
});

it('CONT-REQ-004: any well-formed draft validates; a reviewed draft or a bad line does not', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [[line($rng), line($rng), line($rng), line($rng)], $rng->int(0, 1) === 1],
        function (array $lines, bool $withTranslation) {
            $data = json_decode(repoFile('resources/poems/liushi-jiazi.json'), true);
            $data['poems'][5] = [
                'number' => 6, 'ganzhi' => (new Stick(6))->ganzhi(), 'status' => 'draft', 'grade' => null, 'lines' => $lines, 'variants' => [],
                'translation' => $withTranslation ? ['en' => ['a', 'b', 'c', 'd']] : null,
                'explanation' => $withTranslation ? ['zh' => '解', 'en' => 'Meaning'] : null,
                'source' => null, 'reviewed' => false,
            ];
            $validator = new PoemValidator;
            $reviewed = $data;
            $reviewed['poems'][5]['reviewed'] = true;
            $broken = $data;
            $broken['poems'][5]['lines'][2] = mb_substr($lines[2], 0, 6);

            return $validator->errors($data) === [] && $validator->errors($reviewed) !== [] && $validator->errors($broken) !== [];
        },
        runs: 50,
    );
});

it('CONT-REQ-005: drafts are not published', function () {
    $dir = scratchPoems();
    $this->artisan('poems:import-lines', ['file' => importFile([['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']]])])->assertSuccessful();

    $poems = (new PoemCatalog(new PoemValidator, $dir))->load();
    $drafts = array_filter($poems, fn ($p) => ! $p->published && $p->lines !== null);

    expect($drafts)->not->toBeEmpty()
        ->and(array_filter($drafts, fn ($p) => $p->published))->toBe([]);
});

it('CONT-REQ-006: lists drafts without translations, in order, at most --limit', function () {
    $dir = scratchPoems();
    $entries = array_map(fn ($n) => ['number' => $n, 'ganzhi' => (new Stick($n))->ganzhi(), 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']], [4, 2, 3]);
    $this->artisan('poems:import-lines', ['file' => importFile($entries)])->assertSuccessful();

    expect(Artisan::call('poems:translation-queue', ['--limit' => 2]))->toBe(0);
    $queue = json_decode(Artisan::output(), true);

    expect($queue['remaining'])->toBe(3)
        ->and(array_column($queue['poems'], 'number'))->toBe([2, 3]);
});

it('CONT-REQ-007: merges translations and keeps them unreviewed', function () {
    $dir = scratchPoems();
    $this->artisan('poems:import-lines', ['file' => importFile([['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']]])]);
    $batch = tempDir().'/batch.json';
    file_put_contents($batch, json_encode(['set' => 'liushi-jiazi', 'poems' => [['number' => 2, 'translation' => ['en' => ['a', 'b', 'c', 'd']], 'explanation' => ['zh' => '春天將至。', 'en' => 'Spring is coming.']]]]));

    $this->artisan('poems:merge-translations', ['file' => $batch])->assertSuccessful();
    $poem = json_decode(file_get_contents("{$dir}/liushi-jiazi.json"), true)['poems'][1];

    expect($poem['translation']['en'])->toBe(['a', 'b', 'c', 'd'])
        ->and($poem['explanation']['en'])->toBe('Spring is coming.')
        ->and($poem['reviewed'])->toBeFalse()
        ->and($poem['lines'][0])->toBe('於今此景正當時');

    $this->artisan('poems:translation-queue')->expectsOutputToContain('"remaining": 0');
});

it('CONT-REQ-008, CONT-REQ-009: refuses a bad batch and writes nothing', function (array $entry, string $message) {
    $dir = scratchPoems();
    $this->artisan('poems:import-lines', ['file' => importFile([['number' => 2, 'ganzhi' => '甲寅', 'lines' => ['於今此景正當時', '看看欲吐百花魁', '若能遇得春色到', '一洒清吉脫塵埃']]])]);
    $before = file_get_contents("{$dir}/liushi-jiazi.json");
    $batch = tempDir().'/batch.json';
    file_put_contents($batch, json_encode(['set' => 'liushi-jiazi', 'poems' => [$entry]]));

    $this->artisan('poems:merge-translations', ['file' => $batch])->assertFailed()->expectsOutputToContain($message);

    expect(file_get_contents("{$dir}/liushi-jiazi.json"))->toBe($before);
})->with([
    'three lines' => [['number' => 2, 'translation' => ['en' => ['a', 'b', 'c']], 'explanation' => ['zh' => '解', 'en' => 'x']], 'translation.en must be 4'],
    'no lines yet' => [['number' => 5, 'translation' => ['en' => ['a', 'b', 'c', 'd']], 'explanation' => ['zh' => '解', 'en' => 'x']], 'has no original lines'],
    'singular God' => [['number' => 2, 'translation' => ['en' => ['a', 'b', 'c', 'd']], 'explanation' => ['zh' => '解', 'en' => 'God will help you.']], 'not "God"'],
    'empty explanation' => [['number' => 2, 'translation' => ['en' => ['a', 'b', 'c', 'd']], 'explanation' => ['zh' => '', 'en' => 'x']], 'explanation.zh must not be empty'],
]);

it('CONT-REQ-010, CONT-REQ-011: the poem-translate hook drives the next batch and states the content rules', function () {
    $hook = repoJson('.kiro/hooks/poem-translate.json')['hooks'][0];

    expect($hook)->toMatchArray(['name' => 'poem-translate', 'trigger' => 'PostFileSave'])
        ->and($hook['action']['type'])->toBe('agent')
        ->and(preg_match('#'.$hook['matcher'].'#', 'resources/poems/translations/liushi-jiazi-002-011.json'))->toBe(1)
        ->and(preg_match('#'.$hook['matcher'].'#', 'resources/poems/liushi-jiazi.json'))->toBe(0)
        ->and($hook['action']['prompt'])
        ->toContain('poems:merge-translations')->toContain('poems:translation-queue')->toContain('remaining')
        ->toContain('never change the original Chinese lines')->toContain('exactly four English lines')
        ->toContain('never copy an existing modern interpretation')->toContain('"the gods"')
        ->toContain('do not invent a grade or a source');
});
