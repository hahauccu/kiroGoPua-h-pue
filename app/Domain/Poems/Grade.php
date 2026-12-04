<?php

namespace App\Domain\Poems;

/**
 * Traditional grades of the 60 Jiazi poems with their English names and verdicts
 * (POEM-REQ-005, CONT-REQ-015).
 */
enum Grade: string
{
    case Supreme = '上上';
    case GreatFortune = '大吉';
    case HighFortune = '上吉';
    case Upper = '上';
    case MiddleFortune = '中吉';
    case Even = '中平';
    case Middle = '中';
    case Lower = '下';
    case GreatMisfortune = '下下';

    public function english(): string
    {
        return match ($this) {
            self::Supreme => 'Supreme Fortune',
            self::GreatFortune => 'Great Fortune',
            self::HighFortune => 'High Fortune',
            self::Upper => 'Good Fortune',
            self::MiddleFortune => 'Moderate Fortune',
            self::Even => 'Even',
            self::Middle => 'Middling',
            self::Lower => 'Misfortune',
            self::GreatMisfortune => 'Great Misfortune',
        };
    }

    public function verdict(): Verdict
    {
        return match ($this) {
            self::Supreme, self::GreatFortune, self::HighFortune, self::Upper, self::MiddleFortune => Verdict::Favorable,
            self::Even, self::Middle => Verdict::Neutral,
            self::Lower, self::GreatMisfortune => Verdict::Unfavorable,
        };
    }
}
