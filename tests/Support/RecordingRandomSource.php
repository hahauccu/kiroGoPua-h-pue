<?php

namespace Tests\Support;

use App\Domain\Random\RandomSource;

/**
 * Wraps another source and records every call, or replays a fixed list of values.
 */
final class RecordingRandomSource implements RandomSource
{
    /** @var list<array{int, int}> */
    public array $calls = [];

    /** @param list<int> $script values to return in order; when empty, delegate to $inner */
    public function __construct(private readonly ?RandomSource $inner = null, private array $script = []) {}

    public function int(int $min, int $max): int
    {
        $this->calls[] = [$min, $max];

        return $this->script !== [] ? array_shift($this->script) : ($this->inner ?? new SeededRandomSource(1))->int($min, $max);
    }
}
