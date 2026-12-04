<?php

// Spec: .kiro/specs/ritual-session/requirements.md — RITE-REQ-012, RITE-REQ-013

use App\Domain\Ritual\MoonBlocks;
use App\Domain\Ritual\Ritual;
use App\Domain\Ritual\RitualPhase;
use App\Domain\Ritual\RitualState;
use App\Domain\Ritual\StickDraw;
use App\Support\RitualSession;
use Tests\Support\SeededRandomSource;

it('RITE-REQ-012: keeps the state in the server-side session between requests', function () {
    $random = new SeededRandomSource(1);
    $ritual = new Ritual(new StickDraw($random), new MoonBlocks($random));
    $state = $ritual->draw($ritual->start(RitualState::idle()));

    app(RitualSession::class)->put($state);

    // A new RitualSession instance (as in the next request) reads the same state.
    $again = new RitualSession(app('session.store'));

    expect($again->get()->toArray())->toBe($state->toArray())
        ->and(session(RitualSession::KEY))->toBe($state->toArray());
});

it('RITE-REQ-013: an empty or corrupted session value is treated as idle', function (mixed $value) {
    session([RitualSession::KEY => $value]);

    expect(app(RitualSession::class)->get()->phase)->toBe(RitualPhase::Idle);
})->with([
    'missing' => [null],
    'a string' => ['confirmed'],
    'a list' => [[['phase' => 'confirmed']]],
    'confirmed without a throw' => [['phase' => 'confirmed', 'draws' => 1, 'stick' => 1]],
]);
