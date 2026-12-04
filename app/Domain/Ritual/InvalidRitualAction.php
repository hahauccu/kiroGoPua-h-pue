<?php

namespace App\Domain\Ritual;

use DomainException;

/**
 * An action that the current ritual phase does not allow (RITE-REQ-010).
 */
final class InvalidRitualAction extends DomainException
{
    public static function for(string $action, RitualPhase $phase): self
    {
        return new self("Cannot {$action} while the ritual is {$phase->value}.");
    }
}
