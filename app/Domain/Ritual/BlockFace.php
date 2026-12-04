<?php

namespace App\Domain\Ritual;

use InvalidArgumentException;

/**
 * How one moon block lands (THROW-REQ-001).
 *
 * One roll of 0..399 per block gives the exact weights 199 : 199 : 2
 * (flat side up : rounded side up : standing), decision D-08.
 */
enum BlockFace: string
{
    case Flat = 'flat';
    case Round = 'round';
    case Standing = 'standing';

    public const ROLL_MIN = 0;

    public const ROLL_MAX = 399;

    public const FLAT_MAX = 198;

    public const ROUND_MAX = 397;

    public static function fromRoll(int $roll): self
    {
        return match (true) {
            $roll < self::ROLL_MIN, $roll > self::ROLL_MAX => throw new InvalidArgumentException("Roll {$roll} is outside 0..399."),
            $roll <= self::FLAT_MAX => self::Flat,
            $roll <= self::ROUND_MAX => self::Round,
            default => self::Standing,
        };
    }
}
