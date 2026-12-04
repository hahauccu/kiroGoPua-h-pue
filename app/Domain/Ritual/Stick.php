<?php

namespace App\Domain\Ritual;

use InvalidArgumentException;

/**
 * One fortune stick of the 60 Jiazi set (DRAW-REQ-004..008).
 *
 * The set does not follow the plain sexagenary cycle: each heavenly stem covers
 * six poems. Yang stems take 子寅辰午申戌, yin stems take 丑卯巳未酉亥
 * (checked against published slips: No. 6 甲戌, No. 11 乙酉, No. 14 丙寅).
 */
final readonly class Stick
{
    public const COUNT = 60;

    public const STEMS = ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸'];

    public const YANG_BRANCHES = ['子', '寅', '辰', '午', '申', '戌'];

    public const YIN_BRANCHES = ['丑', '卯', '巳', '未', '酉', '亥'];

    private const DIGITS = ['〇', '一', '二', '三', '四', '五', '六', '七', '八', '九'];

    public function __construct(public int $number)
    {
        if ($number < 1 || $number > self::COUNT) {
            throw new InvalidArgumentException("Stick number {$number} is outside 1..60.");
        }
    }

    /** Stem and branch, e.g. 甲子 for No. 1. */
    public function ganzhi(): string
    {
        $stem = intdiv($this->number - 1, 6);
        $branches = $stem % 2 === 0 ? self::YANG_BRANCHES : self::YIN_BRANCHES;

        return self::STEMS[$stem].$branches[($this->number - 1) % 6];
    }

    /** Chinese numeral, e.g. 二十七 for 27. */
    public function numeral(): string
    {
        $n = $this->number;
        $tens = intdiv($n, 10);
        $ones = $n % 10;

        return match (true) {
            $n < 10 => self::DIGITS[$n],
            $n < 20 => '十'.($ones === 0 ? '' : self::DIGITS[$ones]),
            default => self::DIGITS[$tens].'十'.($ones === 0 ? '' : self::DIGITS[$ones]),
        };
    }

    /** The label painted on the stick, e.g. 第三首. */
    public function label(): string
    {
        return '第'.$this->numeral().'首';
    }

    /** @return array{number: int, ganzhi: string, label: string} */
    public function toArray(): array
    {
        return ['number' => $this->number, 'ganzhi' => $this->ganzhi(), 'label' => $this->label()];
    }
}
