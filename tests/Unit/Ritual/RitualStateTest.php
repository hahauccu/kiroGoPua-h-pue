<?php

// Spec: .kiro/specs/ritual-session/requirements.md

use App\Domain\Ritual\BlockFace;
use App\Domain\Ritual\BlockThrow;
use App\Domain\Ritual\InvalidRitualAction;
use App\Domain\Ritual\MoonBlocks;
use App\Domain\Ritual\Ritual;
use App\Domain\Ritual\RitualPhase;
use App\Domain\Ritual\RitualState;
use App\Domain\Ritual\Stick;
use App\Domain\Ritual\StickDraw;
use Tests\Support\RecordingRandomSource;

const SHENG = [10, 250];   // flat + round
const XIAO = [10, 10];     // flat + flat
const YIN = [250, 250];    // round + round
const LI = [399, 10];      // standing + flat

/** A Ritual whose random source replays $script: stick numbers and block rolls in call order. */
function scripted(array $script): array
{
    $source = new RecordingRandomSource(script: $script);

    return [new Ritual(new StickDraw($source), new MoonBlocks($source)), $source];
}

it('RITE-REQ-001: starting clears the previous round', function () {
    [$ritual] = scripted([7, ...SHENG]);
    $done = $ritual->throw($ritual->draw($ritual->start(RitualState::idle())));

    $fresh = $ritual->start($done);

    expect($fresh->phase)->toBe(RitualPhase::Meditating)
        ->and($fresh->draws)->toBe(0)
        ->and($fresh->stick)->toBeNull()
        ->and($fresh->lastThrow)->toBeNull()
        ->and($fresh->confirmedAt)->toBeNull();
});

it('RITE-REQ-002: drawing uses StickDraw, counts the draw and waits for a throw', function () {
    [$ritual, $source] = scripted([42]);

    $state = $ritual->draw($ritual->start(RitualState::idle()));

    expect($state->phase)->toBe(RitualPhase::AwaitingThrow)
        ->and($state->draws)->toBe(1)
        ->and($state->stick?->number)->toBe(42)
        ->and($source->calls)->toBe([[1, 60]]);
});

it('RITE-REQ-004, RITE-REQ-005: a divine yes confirms the stick with a time', function () {
    [$ritual, $source] = scripted([5, ...SHENG]);
    $now = new DateTimeImmutable('2026-12-04T12:00:00Z');

    $state = $ritual->throw($ritual->draw($ritual->start(RitualState::idle())), $now);

    expect($state->phase)->toBe(RitualPhase::Confirmed)
        ->and($state->revealableStick()?->number)->toBe(5)
        ->and($state->confirmedAt)->toEqual($now)
        ->and(array_slice($source->calls, 1))->toBe([[0, 399], [0, 399]]);
});

it('RITE-REQ-006: standing blocks keep the stick and do not use up a draw', function () {
    [$ritual] = scripted([9, ...LI, ...LI, ...SHENG]);

    $drawn = $ritual->draw($ritual->start(RitualState::idle()));
    $afterLi = $ritual->throw($ritual->throw($drawn));

    expect($afterLi->phase)->toBe(RitualPhase::AwaitingThrow)
        ->and($afterLi->draws)->toBe(1)
        ->and($afterLi->stick?->number)->toBe(9)
        ->and($ritual->throw($afterLi)->phase)->toBe(RitualPhase::Confirmed);
});

it('RITE-REQ-007: laughing or no fails while draws remain and exhausts on the third draw', function () {
    [$ritual] = scripted([1, ...XIAO, 2, ...YIN, 3, ...XIAO]);
    $state = $ritual->start(RitualState::idle());
    $phases = [];

    for ($i = 0; $i < 3; $i++) {
        $state = $ritual->throw($ritual->draw($state));
        $phases[] = [$state->phase, $state->draws, $state->drawsLeft()];
    }

    expect($phases)->toBe([
        [RitualPhase::Failed, 1, 2],
        [RitualPhase::Failed, 2, 1],
        [RitualPhase::Exhausted, 3, 0],
    ])->and($state->revealableStick())->toBeNull();
});

it('RITE-REQ-010: disallowed actions throw, change nothing and use no randomness', function (Closure $setup, string $action) {
    [$ritual, $source] = scripted([4, ...XIAO, 5, ...YIN, 6, ...XIAO, 7, ...SHENG]);
    $state = $setup($ritual);
    $callsBefore = count($source->calls);

    expect(fn () => $ritual->{$action}($state))->toThrow(InvalidRitualAction::class)
        ->and(count($source->calls))->toBe($callsBefore);
})->with([
    'throw while idle' => [fn (Ritual $r) => RitualState::idle(), 'throw'],
    'draw while idle' => [fn (Ritual $r) => RitualState::idle(), 'draw'],
    'throw before drawing' => [fn (Ritual $r) => $r->start(RitualState::idle()), 'throw'],
    'draw twice' => [fn (Ritual $r) => $r->draw($r->start(RitualState::idle())), 'draw'],
    'throw after failing' => [fn (Ritual $r) => $r->throw($r->draw($r->start(RitualState::idle()))), 'throw'],
    'draw after exhausting' => [function (Ritual $r) {
        $s = $r->start(RitualState::idle());
        for ($i = 0; $i < 3; $i++) {
            $s = $r->throw($r->draw($s));
        }

        return $s;
    }, 'draw'],
]);

it('RITE-REQ-010: no draw or throw after a divine yes', function () {
    [$ritual] = scripted([4, ...SHENG]);
    $confirmed = $ritual->throw($ritual->draw($ritual->start(RitualState::idle())));

    expect(fn () => $ritual->draw($confirmed))->toThrow(InvalidRitualAction::class)
        ->and(fn () => $ritual->throw($confirmed))->toThrow(InvalidRitualAction::class);
});

it('RITE-REQ-011: leaving returns to idle from any phase', function () {
    [$ritual] = scripted([4, ...XIAO]);
    $failed = $ritual->throw($ritual->draw($ritual->start(RitualState::idle())));

    expect($ritual->leave($failed))->toEqual(RitualState::idle());
});

it('RITE-REQ-013: round-trips through an array and turns bad data into idle', function () {
    [$ritual] = scripted([4, ...SHENG]);
    $confirmed = $ritual->throw($ritual->draw($ritual->start(RitualState::idle())), new DateTimeImmutable('2026-12-04T12:00:00+00:00'));

    expect(RitualState::fromArray($confirmed->toArray()))->toEqual($confirmed);

    $tampered = [
        'not an array' => 'confirmed',
        'unknown phase' => ['phase' => 'blessed', 'draws' => 1, 'stick' => 4],
        'confirmed without a throw' => ['phase' => 'confirmed', 'draws' => 1, 'stick' => 4, 'throw' => null, 'confirmed_at' => '2026-12-04T12:00:00+00:00'],
        'confirmed by a laugh' => [...$confirmed->toArray(), 'throw' => ['left' => 'flat', 'right' => 'flat']],
        'four draws' => ['phase' => 'awaiting_throw', 'draws' => 4, 'stick' => 4],
        'stick 61' => ['phase' => 'awaiting_throw', 'draws' => 1, 'stick' => 61],
        'draws as text' => ['phase' => 'awaiting_throw', 'draws' => '1', 'stick' => 4],
        'failed on the last draw' => ['phase' => 'failed', 'draws' => 3, 'stick' => 4, 'throw' => ['left' => 'flat', 'right' => 'flat']],
        'bad face' => ['phase' => 'failed', 'draws' => 1, 'stick' => 4, 'throw' => ['left' => 'side', 'right' => 'flat']],
    ];

    foreach ($tampered as $case => $data) {
        expect(RitualState::fromArray($data)->phase)->toBe(RitualPhase::Idle, $case);
    }
});

it('RITE-REQ-008: BlockThrow combinations map to the expected phases', function () {
    $drawn = RitualState::idle()->start()->withDraw(new Stick(1));
    $now = new DateTimeImmutable;

    expect($drawn->withThrow(new BlockThrow(BlockFace::Round, BlockFace::Flat), $now)->revealableStick()?->number)->toBe(1)
        ->and($drawn->withThrow(new BlockThrow(BlockFace::Flat, BlockFace::Flat), $now)->revealableStick())->toBeNull()
        ->and($drawn->withThrow(new BlockThrow(BlockFace::Standing, BlockFace::Standing), $now)->revealableStick())->toBeNull();
});
