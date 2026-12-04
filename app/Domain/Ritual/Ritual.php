<?php

namespace App\Domain\Ritual;

use DateTimeImmutable;

/**
 * Runs ritual actions on a state. Draws and throws come only from the server-side
 * StickDraw and MoonBlocks; an action the phase does not allow fails before any
 * randomness is used (RITE-REQ-010).
 */
final class Ritual
{
    public function __construct(
        private readonly StickDraw $sticks,
        private readonly MoonBlocks $blocks,
    ) {}

    public function start(RitualState $state): RitualState
    {
        return $state->start();
    }

    public function draw(RitualState $state): RitualState
    {
        if (! $state->canDraw()) {
            throw InvalidRitualAction::for('draw a stick', $state->phase);
        }

        return $state->withDraw($this->sticks->draw());
    }

    public function throw(RitualState $state, ?DateTimeImmutable $now = null): RitualState
    {
        if (! $state->canThrow()) {
            throw InvalidRitualAction::for('throw the moon blocks', $state->phase);
        }

        return $state->withThrow($this->blocks->throw(), $now ?? new DateTimeImmutable);
    }

    public function leave(RitualState $state): RitualState
    {
        return $state->leave();
    }
}
