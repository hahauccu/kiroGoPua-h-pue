<?php

namespace App\Domain\Ritual;

use App\Domain\Random\RandomSource;

/**
 * Draws one stick from the cylinder (DRAW-REQ-001). Sticks go back after each draw,
 * so a redraw may give the same number, as with a real cylinder.
 */
final class StickDraw
{
    public function __construct(private readonly RandomSource $random) {}

    public function draw(): Stick
    {
        return new Stick($this->random->int(1, Stick::COUNT));
    }
}
