<?php

// Spec: .kiro/specs/ritual-session/requirements.md — property-based tests over random action sequences.
// RITE-REQ-003, RITE-REQ-008, RITE-REQ-009, RITE-REQ-010 must hold after every step of any sequence.

use App\Domain\Ritual\InvalidRitualAction;
use App\Domain\Ritual\MoonBlocks;
use App\Domain\Ritual\Ritual;
use App\Domain\Ritual\RitualPhase;
use App\Domain\Ritual\RitualState;
use App\Domain\Ritual\StickDraw;
use App\Domain\Ritual\ThrowOutcome;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const ACTIONS = ['start', 'draw', 'throw', 'leave'];

/**
 * An independent model of the rules, written from the spec rather than from the code:
 * which phase follows, or null when the action is not allowed.
 */
function oraclePhase(RitualPhase $phase, int $draws, string $action, ?ThrowOutcome $outcome): ?RitualPhase
{
    return match ($action) {
        'start' => RitualPhase::Meditating,
        'leave' => RitualPhase::Idle,
        'draw' => in_array($phase, [RitualPhase::Meditating, RitualPhase::Failed], true) && $draws < 3 ? RitualPhase::AwaitingThrow : null,
        'throw' => $phase !== RitualPhase::AwaitingThrow ? null : match ($outcome) {
            ThrowOutcome::Sheng => RitualPhase::Confirmed,
            ThrowOutcome::Li => RitualPhase::AwaitingThrow,
            default => $draws < 3 ? RitualPhase::Failed : RitualPhase::Exhausted,
        },
    };
}

it('RITE-REQ-003, RITE-REQ-008, RITE-REQ-009, RITE-REQ-010: invariants hold after every step of any action sequence', function () {
    Property::forAll(
        function (SeededRandomSource $rng) {
            // Bias towards draw/throw so long rounds (and exhaustion) are reached often.
            $length = $rng->int(1, 40);
            $actions = [];
            for ($i = 0; $i < $length; $i++) {
                $r = $rng->int(0, 9);
                $actions[] = $r < 1 ? 'start' : ($r < 2 ? 'leave' : ($r < 6 ? 'draw' : 'throw'));
            }

            return [$actions, $rng->int(0, PHP_INT_MAX)];
        },
        function (array $actions, int $seed) {
            $random = new SeededRandomSource($seed);
            $ritual = new Ritual(new StickDraw($random), new MoonBlocks($random));
            $state = RitualState::idle();

            foreach ($actions as $action) {
                $before = $state;

                try {
                    $state = $ritual->{$action}($state);
                    $allowed = true;
                } catch (InvalidRitualAction) {
                    $allowed = false;
                }

                $expected = oraclePhase($before->phase, $before->draws, $action, $allowed && $action === 'throw' ? $state->lastThrow?->outcome : null);

                // RITE-REQ-010: refused exactly when the model refuses, and nothing changes.
                if ($allowed !== ($expected !== null) || (! $allowed && $state !== $before)) {
                    return false;
                }
                // The model and the implementation agree on the next phase and on the draw count:
                // start and leave reset it, draw adds one, any throw (including 立筊) leaves it alone.
                $expectedDraws = match ($action) {
                    'start', 'leave' => 0,
                    'draw' => $before->draws + 1,
                    'throw' => $before->draws,
                };
                if ($allowed && ($state->phase !== $expected || $state->draws !== $expectedDraws)) {
                    return false;
                }
                // RITE-REQ-003
                if ($state->draws < 0 || $state->draws > 3) {
                    return false;
                }
                // RITE-REQ-008: a stick can be revealed only after a divine yes.
                $revealable = $state->revealableStick() !== null;
                if ($revealable !== ($state->phase === RitualPhase::Confirmed) || ($revealable && $state->lastThrow?->outcome !== ThrowOutcome::Sheng)) {
                    return false;
                }
                // RITE-REQ-009: the stick changes only when drawing (start and leave clear it).
                if (! in_array($action, ['draw', 'start', 'leave'], true) && $state->stick?->number !== $before->stick?->number) {
                    return false;
                }
                // The persisted form rebuilds the same state.
                if (RitualState::fromArray($state->toArray())->toArray() !== $state->toArray()) {
                    return false;
                }
            }

            return true;
        },
        runs: 500,
    );
});

it('RITE-REQ-007: exhaustion is reachable and only after exactly three draws', function () {
    $exhausted = 0;

    Property::forAll(
        fn (SeededRandomSource $rng) => [$rng->int(0, PHP_INT_MAX)],
        function (int $seed) use (&$exhausted) {
            $random = new SeededRandomSource($seed);
            $ritual = new Ritual(new StickDraw($random), new MoonBlocks($random));
            $state = $ritual->start(RitualState::idle());

            while (! in_array($state->phase, [RitualPhase::Confirmed, RitualPhase::Exhausted], true)) {
                $state = $state->canDraw() ? $ritual->draw($state) : $ritual->throw($state);
            }

            if ($state->phase === RitualPhase::Exhausted) {
                $exhausted++;

                return $state->draws === 3;
            }

            return $state->draws >= 1 && $state->draws <= 3;
        },
        runs: 400,
    );

    // About 13% of rounds should end without a divine yes (0.505^3); 400 rounds make zero practically impossible.
    expect($exhausted)->toBeGreaterThan(0);
});
