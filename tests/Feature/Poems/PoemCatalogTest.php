<?php

// Spec: .kiro/specs/poem-catalog/requirements.md

use App\Domain\Poems\Grade;
use App\Domain\Poems\PoemCatalog;
use App\Domain\Ritual\Stick;

it('POEM-REQ-001/003: loads the 60 Jiazi set with stem-branches matching Stick', function () {
    $poems = app(PoemCatalog::class)->load();

    expect(array_keys($poems))->toBe(range(1, 60));
    foreach ($poems as $n => $poem) {
        expect($poem->ganzhi)->toBe((new Stick($n))->ganzhi());
    }
});

it('POEM-REQ-002: looks poems up by number and rejects unknown numbers and sets', function () {
    $catalog = app(PoemCatalog::class);

    expect($catalog->poem(1)->number)->toBe(1)
        ->and(fn () => $catalog->poem(61))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $catalog->poem(1, 'guanyin-100'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $catalog->poem(1, '../../.env'))->toThrow(InvalidArgumentException::class, 'Invalid poem set name');
});

it('POEM-REQ-011: poem 1 is published with the verified text; the other 59 are pending', function () {
    $poems = app(PoemCatalog::class)->load();

    expect($poems[1]->published)->toBeTrue()
        ->and($poems[1]->lines)->toBe(['日出便見風雲散', '光明清淨照世間', '一向前途通大道', '萬事清吉保平安'])
        ->and($poems[1]->grade)->toBe(Grade::GreatFortune)
        ->and($poems[1]->verdict()?->zh())->toBe('吉')
        ->and(count(array_filter($poems, fn ($p) => ! $p->published)))->toBe(59);
});

it('POEM-REQ-009: poems:validate passes on format and fails with --complete while poems are pending', function () {
    $this->artisan('poems:validate')->assertSuccessful()->expectsOutputToContain('1 published');
    $this->artisan('poems:validate --complete')->assertFailed();
    $this->artisan('poems:validate no-such-set')->assertFailed();
});
