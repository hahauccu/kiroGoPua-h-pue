<?php

namespace App\Domain\Ritual;

/**
 * Where a ritual round is (ritual-session spec).
 */
enum RitualPhase: string
{
    /** Not started, or the person left. */
    case Idle = 'idle';

    /** Holding the question in mind; next step is drawing a stick. */
    case Meditating = 'meditating';

    /** A stick is drawn; next step is throwing the moon blocks. */
    case AwaitingThrow = 'awaiting_throw';

    /** Laughing or no answer with draws left: draw again or leave. */
    case Failed = 'failed';

    /** Divine yes: the stick is confirmed and its poem may be revealed. */
    case Confirmed = 'confirmed';

    /** Three draws without a divine yes: "not meant to be today". */
    case Exhausted = 'exhausted';
}
