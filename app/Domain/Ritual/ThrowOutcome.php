<?php

namespace App\Domain\Ritual;

/**
 * The traditional reading of a pair of moon blocks (THROW-REQ-003..007).
 */
enum ThrowOutcome: string
{
    /** 聖筊: one flat, one round. The gods say OK. */
    case Sheng = 'sheng';

    /** 笑筊: both flat sides up. The gods laugh. */
    case Xiao = 'xiao';

    /** 陰筊: both rounded sides up. The gods say no. */
    case Yin = 'yin';

    /** 立筊: at least one block stands. The gods are here; throw again. */
    case Li = 'li';

    public static function classify(BlockFace $left, BlockFace $right): self
    {
        return match (true) {
            $left === BlockFace::Standing || $right === BlockFace::Standing => self::Li,
            $left !== $right => self::Sheng,
            $left === BlockFace::Flat => self::Xiao,
            default => self::Yin,
        };
    }

    /** Only 聖筊 confirms the stick. */
    public function isSuccess(): bool
    {
        return $this === self::Sheng;
    }

    /** 立筊 does not use up one of the three draws (D-09). */
    public function consumesAttempt(): bool
    {
        return $this !== self::Li;
    }
}
