<?php

// Spec: .kiro/specs/poem-catalog/requirements.md

use App\Domain\Poems\Grade;
use App\Domain\Poems\PoemValidator;
use App\Domain\Poems\Verdict;
use App\Domain\Ritual\Stick;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

function pendingPoem(int $n): array
{
    return ['number' => $n, 'ganzhi' => (new Stick($n))->ganzhi(), 'status' => 'pending', 'grade' => null, 'lines' => null, 'translation' => null, 'explanation' => null, 'source' => null, 'reviewed' => false];
}

function publishedPoem(int $n, array $override = []): array
{
    return array_replace([
        'number' => $n, 'ganzhi' => (new Stick($n))->ganzhi(), 'status' => 'published', 'grade' => '上上',
        'lines' => ['日出便見風雲散', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安'],
        'translation' => ['en' => ['a', 'b', 'c', 'd']],
        'explanation' => ['zh' => '解', 'en' => 'Meaning'],
        'source' => 'public domain', 'reviewed' => false,
    ], $override);
}

function poemSet(array $poems): array
{
    return ['set' => 'test', 'poems' => $poems];
}

function fullSet(?callable $change = null): array
{
    $poems = array_map(fn ($n) => $n === 1 ? publishedPoem(1) : pendingPoem($n), range(1, 60));

    return poemSet($change ? $change($poems) : $poems);
}

it('POEM-REQ-003: accepts 60 poems in order with matching stem-branch', function () {
    expect((new PoemValidator)->errors(fullSet()))->toBe([]);
});

it('POEM-REQ-003: rejects a wrong count, order or stem-branch', function (callable $change, string $message) {
    expect(implode("\n", (new PoemValidator)->errors(fullSet($change))))->toContain($message);
})->with([
    'missing poem' => [fn ($p) => array_slice($p, 0, 59), 'expected 60 poems, found 59'],
    'wrong number' => [fn ($p) => [...array_slice($p, 0, 2), [...$p[2], 'number' => 9], ...array_slice($p, 3)], 'poem 3: number must be 3'],
    'plain cycle ganzhi' => [fn ($p) => [$p[0], [...$p[1], 'ganzhi' => '乙丑'], ...array_slice($p, 2)], 'poem 2: ganzhi must be 甲寅'],
]);

it('POEM-REQ-004: requires four lines of exactly seven Chinese characters', function (array $lines) {
    $errors = (new PoemValidator)->errors(fullSet(fn ($p) => [publishedPoem(1, ['lines' => $lines]), ...array_slice($p, 1)]));

    expect($errors)->not->toBe([]);
})->with([
    'three lines' => [['日出便見風雲散', '光明清淨照世間', '一向前途通大道']],
    'six characters' => [['日出便見風雲', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安']],
    'punctuation' => [['日出便見風雲，', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安']],
    'latin letters' => [['日出便見風雲A', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安']],
]);

it('POEM-REQ-004: any string that is not seven Han characters is rejected as a line', function () {
    $alphabet = ['日', '月', 'a', '，', ' ', '1', '風'];

    Property::forAll(
        function (SeededRandomSource $rng) use ($alphabet) {
            $line = '';
            for ($i = 0, $len = $rng->int(0, 9); $i < $len; $i++) {
                $line .= $alphabet[$rng->int(0, count($alphabet) - 1)];
            }

            return [$line];
        },
        function (string $line) {
            $valid = preg_match('/^\p{Han}{7}$/u', $line) === 1;
            $lines = [$line, '光明清淨照世間', '一向前途通大道', '萬事清吉保平安'];
            $errors = (new PoemValidator)->errors(fullSet(fn ($p) => [publishedPoem(1, ['lines' => $lines]), ...array_slice($p, 1)]));

            return $valid === ($errors === []);
        },
        runs: 300,
    );
});

it('POEM-REQ-005, CONT-REQ-015: maps every grade, including 大吉, to English and to a verdict', function () {
    $verdicts = array_map(fn (Grade $g) => [$g->value, $g->english(), $g->verdict()->zh()], Grade::cases());

    expect($verdicts)->toBe([
        ['上上', 'Supreme Fortune', '吉'], ['大吉', 'Great Fortune', '吉'], ['上吉', 'High Fortune', '吉'], ['上', 'Good Fortune', '吉'], ['中吉', 'Moderate Fortune', '吉'],
        ['中平', 'Even', '平'], ['中', 'Middling', '平'], ['下', 'Misfortune', '凶'], ['下下', 'Great Misfortune', '凶'],
    ])->and(Verdict::Favorable->en())->toBe('Favorable');
});

it('POEM-REQ-005/006/007: published poems need grade, translation, explanations, source and review flag', function (string $field, mixed $value, string $message) {
    $override = $field === 'explanation.en' ? ['explanation' => ['zh' => '解', 'en' => '']] : [$field => $value];
    $errors = (new PoemValidator)->errors(fullSet(fn ($p) => [publishedPoem(1, $override), ...array_slice($p, 1)]));

    expect(implode("\n", $errors))->toContain($message);
})->with([
    ['grade', '超吉', 'grade must be one of'],
    ['translation', ['en' => ['a', 'b', 'c']], 'translation.en must be 4 non-empty lines'],
    ['explanation.en', null, 'explanation.en must not be empty'],
    ['source', '', 'source must name'],
    ['reviewed', 'yes', 'reviewed must be true or false'],
]);

it('POEM-REQ-008: pending poems must leave content fields null', function () {
    $errors = (new PoemValidator)->errors(fullSet(fn ($p) => [$p[0], [...$p[1], 'lines' => ['x']], ...array_slice($p, 2)]));

    expect(implode("\n", $errors))->toContain('poem 2: lines must be null while pending');
});

it('POEM-REQ-009: lists pending and unreviewed poems as incomplete', function () {
    $set = fullSet(fn ($p) => [publishedPoem(1, ['reviewed' => true]), publishedPoem(2, ['ganzhi' => '甲寅']), ...array_slice($p, 2)]);

    expect((new PoemValidator)->incomplete($set))->toBe(range(2, 60));
});
