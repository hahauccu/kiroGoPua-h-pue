<?php

namespace App\Domain\Ritual;

/**
 * One throw of the pair: both faces for the animation, and the outcome (THROW-REQ-008).
 */
final readonly class BlockThrow
{
    public ThrowOutcome $outcome;

    public function __construct(public BlockFace $left, public BlockFace $right)
    {
        $this->outcome = ThrowOutcome::classify($left, $right);
    }

    /** @return array{left: string, right: string, outcome: string} */
    public function toArray(): array
    {
        return ['left' => $this->left->value, 'right' => $this->right->value, 'outcome' => $this->outcome->value];
    }
}
