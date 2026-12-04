<?php

namespace App\Http\Controllers;

use App\Domain\Ritual\Ritual;
use App\Domain\Ritual\RitualState;
use App\Http\Resources\RitualStateResource;
use App\Support\RitualSession;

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

    /** @param callable(RitualState): RitualState $action */
    private function apply(callable $action): RitualStateResource
    {
        $state = $action($this->session->get());
        $this->session->put($state);

        return new RitualStateResource($state);
    }
}
