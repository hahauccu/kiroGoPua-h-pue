<?php

namespace App\Domain\Ritual;

use App\Domain\Random\RandomSource;

/**
 * Throws the pair of moon blocks (THROW-REQ-002). Randomness only comes from RandomSource.
 */
final class MoonBlocks
{
    public function __construct(private readonly RandomSource $random) {}

    public function throw(): BlockThrow
    {
        $left = BlockFace::fromRoll($this->random->int(BlockFace::ROLL_MIN, BlockFace::ROLL_MAX));
        $right = BlockFace::fromRoll($this->random->int(BlockFace::ROLL_MIN, BlockFace::ROLL_MAX));

        return new BlockThrow($left, $right);
    }
}
