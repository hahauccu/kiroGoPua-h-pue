<?php

namespace App\Domain\Poems;

use InvalidArgumentException;
use RuntimeException;

/**
 * Loads poem sets from resources/poems/<set>.json (POEM-REQ-001, POEM-REQ-002).
 */
final class PoemCatalog
{
    public const DEFAULT_SET = 'liushi-jiazi';

    /** @var array<string, array<int, Poem>> */
    private array $sets = [];

    public function __construct(
        private readonly PoemValidator $validator,
        private readonly ?string $directory = null,
    ) {}

    public function poem(int $number, string $set = self::DEFAULT_SET): Poem
    {
        return $this->load($set)[$number]
            ?? throw new InvalidArgumentException("Poem {$number} does not exist in set {$set}.");
    }

    /** @return array<int, Poem> keyed by number */
    public function load(string $set = self::DEFAULT_SET): array
    {
        if (isset($this->sets[$set])) {
            return $this->sets[$set];
        }

        $data = $this->read($set);
        $errors = $this->validator->errors($data);
        if ($errors !== []) {
            throw new RuntimeException("Poem set {$set} is invalid: ".implode('; ', array_slice($errors, 0, 5)));
        }

        $poems = [];
        foreach ($data['poems'] as $entry) {
            $poems[$entry['number']] = Poem::fromArray($entry);
        }

        return $this->sets[$set] = $poems;
    }

    /** @return array<string, mixed> */
    public function read(string $set): array
    {
        if (preg_match('/^[a-z0-9-]+$/', $set) !== 1) {
            throw new InvalidArgumentException("Invalid poem set name {$set}.");
        }

        $file = ($this->directory ?? resource_path('poems')).'/'.$set.'.json';
        if (! is_file($file)) {
            throw new InvalidArgumentException("Poem set {$set} does not exist.");
        }

        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
