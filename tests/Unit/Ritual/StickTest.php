<?php

// Spec: .kiro/specs/stick-draw/requirements.md

use App\Domain\Ritual\Stick;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

it('DRAW-REQ-004: derives the stem from (n-1)/6 and the branch from the yang or yin list', function () {
    foreach (range(1, 60) as $n) {
        $stem = intdiv($n - 1, 6);
        $branches = $stem % 2 === 0 ? ['子', '寅', '辰', '午', '申', '戌'] : ['丑', '卯', '巳', '未', '酉', '亥'];

        expect((new Stick($n))->ganzhi())->toBe(Stick::STEMS[$stem].$branches[($n - 1) % 6], "stick {$n}");
    }
});

it('DRAW-REQ-005: gives 60 distinct stem-branch pairs matching the published checkpoints', function () {
    $all = array_map(fn (int $n) => (new Stick($n))->ganzhi(), range(1, 60));

    expect(array_unique($all))->toHaveCount(60)
        ->and([$all[0], $all[5], $all[10], $all[13], $all[59]])->toBe(['甲子', '甲戌', '乙酉', '丙寅', '癸亥'])
        ->and($all[1])->toBe('甲寅'); // not 乙丑 as in the plain sexagenary cycle
});

it('DRAW-REQ-006: rejects numbers outside 1..60', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [$rng->int(0, 1) === 0 ? $rng->int(-1000, 0) : $rng->int(61, 1000)],
        function (int $n) {
            try {
                new Stick($n);
            } catch (InvalidArgumentException) {
                return true;
            }

            return false;
        },
    );
});

it('DRAW-REQ-007: writes the Chinese numeral and label', function (int $n, string $numeral) {
    $stick = new Stick($n);

    expect($stick->numeral())->toBe($numeral)
        ->and($stick->label())->toBe("第{$numeral}首")
        ->and($stick->toArray())->toBe(['number' => $n, 'ganzhi' => $stick->ganzhi(), 'label' => "第{$numeral}首"]);
})->with([
    [1, '一'], [3, '三'], [9, '九'], [10, '十'], [11, '十一'], [19, '十九'],
    [20, '二十'], [21, '二十一'], [27, '二十七'], [30, '三十'], [59, '五十九'], [60, '六十'],
]);

it('DRAW-REQ-008: pairs yang stems with yang branches and yin with yin', function () {
    $yang = ['甲', '丙', '戊', '庚', '壬', '子', '寅', '辰', '午', '申', '戌'];

    Property::forAll(
        fn (SeededRandomSource $rng) => [new Stick($rng->int(1, 60))],
        function (Stick $stick) use ($yang) {
            [$stem, $branch] = mb_str_split($stick->ganzhi());

            return in_array($stem, $yang, true) === in_array($branch, $yang, true);
        },
    );
});
