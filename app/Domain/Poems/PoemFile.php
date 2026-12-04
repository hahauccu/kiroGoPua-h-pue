<?php

namespace App\Domain\Poems;

use InvalidArgumentException;
use RuntimeException;

/**
 * Reads and writes resources/poems/<set>.json in one fixed format.
 * A write is refused when the result would not validate (CONT-REQ-002, CONT-REQ-008).
 */
final class PoemFile
{
    public function __construct(
        private readonly PoemValidator $validator,
        private readonly ?string $directory = null,
    ) {}

    public function path(string $set): string
    {
        if (preg_match('/^[a-z0-9-]+$/', $set) !== 1) {
            throw new InvalidArgumentException("Invalid poem set name {$set}.");
        }

        return ($this->directory ?? resource_path('poems')).'/'.$set.'.json';
    }

    /** @return array<string, mixed> */
    public function read(string $set): array
    {
        $file = $this->path($set);
        if (! is_file($file)) {
            throw new InvalidArgumentException("Poem set {$set} does not exist.");
        }

        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws RuntimeException with the validation errors when $data is invalid
     */
    public function write(string $set, array $data): void
    {
        $errors = $this->validator->errors($data);
        if ($errors !== []) {
            throw new RuntimeException(implode("\n", $errors));
        }

        file_put_contents($this->path($set), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
}
