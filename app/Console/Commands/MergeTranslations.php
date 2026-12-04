<?php

namespace App\Console\Commands;

use App\Domain\Poems\PoemFile;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;

/**
 * php artisan poems:merge-translations <file> [--set=]  (CONT-REQ-007, CONT-REQ-008)
 *
 * Batch file: {"set": "...", "poems": [{"number", "translation": {"en": [4]}, "explanation": {"zh", "en"}}]}
 */
class MergeTranslations extends Command
{
    protected $signature = 'poems:merge-translations {file : Translation batch file} {--set=}';

    protected $description = 'Merge a batch of translations and explanations into a poem set';

    public function handle(PoemFile $poems): int
    {
        $file = (string) $this->argument('file');

        try {
            $batch = json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error("Cannot read {$file}: {$e->getMessage()}");

            return self::FAILURE;
        }

        $set = (string) ($this->option('set') ?: ($batch['set'] ?? ''));
        $entries = $batch['poems'] ?? null;
        if ($set === '' || ! is_array($entries) || $entries === []) {
            $this->error('The batch needs a "set" and a non-empty "poems" list.');

            return self::FAILURE;
        }

        $data = $poems->read($set);
        $errors = [];

        foreach ($entries as $i => $entry) {
            $n = $entry['number'] ?? null;
            $poem = is_int($n) ? ($data['poems'][$n - 1] ?? null) : null;

            if ($poem === null) {
                $errors[] = 'entry '.($i + 1).': unknown poem number';

                continue;
            }
            if (! is_array($poem['lines'] ?? null)) {
                $errors[] = "poem {$n}: has no original lines yet";

                continue;
            }

            $data['poems'][$n - 1] = [
                ...$poem,
                'translation' => ['en' => $entry['translation']['en'] ?? null],
                'explanation' => ['zh' => $entry['explanation']['zh'] ?? null, 'en' => $entry['explanation']['en'] ?? null],
                'reviewed' => false,
            ];
        }

        if ($errors === []) {
            try {
                $poems->write($set, $data);
            } catch (RuntimeException $e) {
                $errors = explode("\n", $e->getMessage());
            }
        }

        if ($errors !== []) {
            array_map(fn (string $e) => $this->error($e), $errors);
            $this->error('Nothing was written.');

            return self::FAILURE;
        }

        $this->info("{$set}: merged ".count($entries).' translation(s); they stay unreviewed until a person checks them.');

        return self::SUCCESS;
    }
}
