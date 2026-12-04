<?php

namespace App\Http\Controllers;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemNotAvailable;
use App\Domain\Ritual\InvalidRitualAction;
use App\Domain\Ritual\Ritual;
use App\Domain\Ritual\RitualState;
use App\Http\Resources\PoemResource;
use App\Http\Resources\RitualStateResource;
use App\Support\RitualSession;
use Illuminate\Http\JsonResponse;

/**
 * JSON endpoints for the ritual (ritual-http spec).
 *
 * The front end only names an action. Nothing from the request is read
 * (HTTP-REQ-005, HTTP-REQ-006): draws and throws come from the server.
 */
class RitualController extends Controller
{
    public function __construct(
        private readonly Ritual $ritual,
        private readonly RitualSession $session,
    ) {}

    public function show(): RitualStateResource
    {
        return new RitualStateResource($this->session->get());
    }

    public function start(): RitualStateResource
    {
        return $this->apply(fn (RitualState $s) => $this->ritual->start($s));
    }

    public function draw(): RitualStateResource
    {
        return $this->apply(fn (RitualState $s) => $this->ritual->draw($s));
    }

    public function throw(): RitualStateResource
    {
        return $this->apply(fn (RitualState $s) => $this->ritual->throw($s));
    }

    public function leave(): RitualStateResource
    {
        return $this->apply(fn (RitualState $s) => $this->ritual->leave($s));
    }

    /**
     * The confirmed stick's poem (fortune-reveal spec). Only a divine yes unlocks it,
     * and the number always comes from the session (REVL-REQ-001..007).
     */
    public function fortune(PoemCatalog $catalog): JsonResponse
    {
        $state = $this->session->get();
        $stick = $state->revealableStick() ?? throw InvalidRitualAction::for('reveal the poem', $state->phase);

        $poem = $catalog->poem($stick->number);
        if (! $poem->published) {
            throw PoemNotAvailable::number($stick->number);
        }

        return (new PoemResource($poem))->response()->header('Cache-Control', 'no-store, private');
    }

    /** @param callable(RitualState): RitualState $action */
    private function apply(callable $action): RitualStateResource
    {
        $state = $action($this->session->get());
        $this->session->put($state);

        return new RitualStateResource($state);
    }
}
