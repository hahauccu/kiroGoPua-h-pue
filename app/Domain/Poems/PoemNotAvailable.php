<?php

namespace App\Domain\Poems;

use DomainException;

/**
 * The confirmed stick's poem is not published yet (REVL-REQ-006).
 */
final class PoemNotAvailable extends DomainException
{
    public static function number(int $number): self
    {
        return new self("Poem {$number} is not available yet.");
    }
}
