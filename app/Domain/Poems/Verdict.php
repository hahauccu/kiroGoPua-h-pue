<?php

namespace App\Domain\Poems;

/**
 * The plain reading of a poem's grade (POEM-REQ-005).
 */
enum Verdict: string
{
    case Favorable = 'favorable';
    case Neutral = 'neutral';
    case Unfavorable = 'unfavorable';

    public function zh(): string
    {
        return match ($this) {
            self::Favorable => '吉',
            self::Neutral => '平',
            self::Unfavorable => '凶',
        };
    }

    public function en(): string
    {
        return ucfirst($this->value);
    }
}
