<?php

namespace App\Http\Resources;

use App\Domain\Ritual\RitualState;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The ritual state as the front end sees it (HTTP-REQ-003, HTTP-REQ-004).
 * No poem content: the poem is only available from fortune-reveal.
 *
 * @property RitualState $resource
 */
class RitualStateResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $state = $this->resource;

        return [
            'phase' => $state->phase->value,
            'draws' => $state->draws,
            'draws_left' => $state->drawsLeft(),
            'max_draws' => RitualState::MAX_DRAWS,
            'can_draw' => $state->canDraw(),
            'can_throw' => $state->canThrow(),
            'stick' => $state->stick?->toArray(),
            'throw' => $state->lastThrow?->toArray(),
            'revealable' => $state->revealableStick() !== null,
        ];
    }
}
