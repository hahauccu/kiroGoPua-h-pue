<?php

namespace App\Console\Commands;

use App\Domain\Poems\Grade;
use App\Domain\Poems\PoemFile;
use App\Domain\Poems\PoemValidator;
use App\Domain\Ritual\Stick;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;

/**
 * php artisan poems:import-lines <file> [--set=]  (CONT-REQ-001..003)
 *
 * The import file is a JSON list of {number, ganzhi, lines[4], variants[]}.
 */
class ImportPoemLines extends Command
{
    protected $signature = 'poems:import-lines {file : JSON list of {number, ganzhi, lines, variants, source?}} {--set=liushi-jiazi} {--grade-field= : Entry field holding the traditional grade, e.g. level_spiritfile}';

    protected $description = 'Import original poem lines into a poem set as drafts';

    public function handle(PoemFile $poems): int
    {
        $set = (string) $this->option('set');
        $file = (string) $this->argument('file');

        try {
            $import = json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error("Cannot read {$file}: {$e->getMessage()}");

            return self::FAILURE;
        }

        $gradeField = (string) $this->option('grade-field');
        $errors = $this->importErrors(is_array($import) ? $import : [], $gradeField);
        if ($errors !== []) {
            array_map(fn (string $e) => $this->error($e), $errors);

            return self::FAILURE;
        }

        $data = $poems->read($set);
        $imported = $skipped = 0;

        foreach ($import as $entry) {
            $index = $entry['number'] - 1;
            $poem = $data['poems'][$index];

            // CONT-REQ-013: source and grade, when the import carries them.
            $meta = array_filter([
                'source' => $entry['source'] ?? null,
                'grade' => $gradeField === '' ? null : $entry[$gradeField],
            ], fn ($v) => $v !== null);

            if ($poem['status'] === 'published') {
                $data['poems'][$index] = [...$poem, ...$meta]; // CONT-REQ-003: the text itself is never touched
                $skipped++;

                continue;
            }

            $data['poems'][$index] = [
                ...$poem,
                ...$meta,
                'status' => 'draft',
                'lines' => array_values($entry['lines']),
                'variants' => array_values($entry['variants'] ?? []),
                'reviewed' => false,
            ];
            $imported++;
        }

        try {
            $poems->write($set, $data);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$set}: imported {$imported} poem(s) as drafts, kept {$skipped} published poem(s) unchanged.");

        return self::SUCCESS;
    }

    /**
     * @param  array<int|string, mixed>  $import
     * @return list<string>
     */
    private function importErrors(array $import, string $gradeField = ''): array
    {
        if ($import === [] || ! array_is_list($import)) {
            return ['the import file must be a non-empty JSON list'];
        }

        $errors = [];
        $seen = [];
        foreach ($import as $i => $entry) {
            $n = is_array($entry) ? ($entry['number'] ?? null) : null;
            $at = 'entry '.($i + 1);

            if (! is_int($n) || $n < 1 || $n > Stick::COUNT) {
                $errors[] = "{$at}: number must be 1..60";

                continue;
            }
            if (isset($seen[$n])) {
                $errors[] = "{$at}: number {$n} appears twice";
            }
            $seen[$n] = true;

            $expected = (new Stick($n))->ganzhi();
            if (($entry['ganzhi'] ?? null) !== $expected) {
                $errors[] = "{$at} (poem {$n}): ganzhi must be {$expected}";
            }
            if (! PoemValidator::isPoemLines($entry['lines'] ?? null)) {
                $errors[] = "{$at} (poem {$n}): lines must be 4 lines of exactly 7 Chinese characters";
            }
            foreach ($entry['variants'] ?? [] as $variant) {
                if (! PoemValidator::isPoemLine($variant)) {
                    $errors[] = "{$at} (poem {$n}): variant \"{$variant}\" is not a 7-character line";
                }
            }
            if ($gradeField !== '' && Grade::tryFrom((string) ($entry[$gradeField] ?? '')) === null) {
                $errors[] = "{$at} (poem {$n}): {$gradeField} \"".($entry[$gradeField] ?? 'null').'" is not a known grade';
            }
            if (array_key_exists('source', $entry) && (! is_string($entry['source']) || trim($entry['source']) === '')) {
                $errors[] = "{$at} (poem {$n}): source must be a non-empty string";
            }
        }

        return $errors;
    }
}
