<?php

namespace App\Support;

use App\Domain\Ritual\RitualState;
use Illuminate\Contracts\Session\Session;

/**
 * Keeps the ritual state in the server-side session (RITE-REQ-012, RITE-REQ-013).
 * The browser only holds the session cookie; it never sees or sets the state.
 */
final class RitualSession
{
    public const KEY = 'ritual';

    public function __construct(private readonly Session $session) {}

    public function get(): RitualState
    {
        return RitualState::fromArray($this->session->get(self::KEY));
    }

    public function put(RitualState $state): void
    {
        $this->session->put(self::KEY, $state->toArray());
    }
}
