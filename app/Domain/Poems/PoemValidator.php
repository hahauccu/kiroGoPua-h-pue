<?php

namespace App\Domain\Poems;

use App\Domain\Ritual\Stick;

/**
 * Checks a decoded poem file (POEM-REQ-003..009, CONT-REQ-004, CONT-REQ-009).
 * Returns readable error messages.
 *
 * Status:
 *   pending    only number and stem-branch
 *   draft      original lines present; other content may still be null (not shown to users)
 *   published  everything present
 */
final class PoemValidator
{
    public const STATUSES = ['pending', 'draft', 'published'];

    private const NULL_WHEN_PENDING = ['grade', 'lines', 'variants', 'translation', 'explanation', 'source'];

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public function errors(array $data): array
    {
        $errors = [];
        $poems = $data['poems'] ?? null;

        if (! is_array($poems)) {
            return ['the file has no "poems" list'];
        }

        if (count($poems) !== Stick::COUNT) {
            $errors[] = 'expected '.Stick::COUNT.' poems, found '.count($poems);
        }

        foreach (array_values($poems) as $index => $poem) {
            $number = $index + 1;
            $at = "poem {$number}";

            if (! is_array($poem)) {
                $errors[] = "{$at}: not an object";

                continue;
            }
            if (($poem['number'] ?? null) !== $number) {
                $errors[] = "{$at}: number must be {$number}";
            }
            if ($number <= Stick::COUNT && ($poem['ganzhi'] ?? null) !== (new Stick($number))->ganzhi()) {
                $errors[] = "{$at}: ganzhi must be ".(new Stick($number))->ganzhi();
            }

            $errors = [...$errors, ...match ($poem['status'] ?? null) {
                'published' => $this->contentErrors($at, $poem, required: true),
                'draft' => [...$this->contentErrors($at, $poem, required: false), ...$this->draftErrors($at, $poem)],
                'pending' => $this->pendingErrors($at, $poem),
                default => ["{$at}: status must be one of ".implode(', ', self::STATUSES)],
            }];
        }

        return $errors;
    }

    /**
     * Poem numbers that are not yet published and reviewed.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    public function incomplete(array $data): array
    {
        $incomplete = [];
        foreach ($data['poems'] ?? [] as $poem) {
            if (($poem['status'] ?? null) !== 'published' || ($poem['reviewed'] ?? false) !== true) {
                $incomplete[] = (int) ($poem['number'] ?? 0);
            }
        }

        return $incomplete;
    }

    /** True when a value is a list of exactly four seven-character Han lines. */
    public static function isPoemLines(mixed $lines): bool
    {
        if (! is_array($lines) || count($lines) !== 4 || ! array_is_list($lines)) {
            return false;
        }

        foreach ($lines as $line) {
            if (! self::isPoemLine($line)) {
                return false;
            }
        }

        return true;
    }

    public static function isPoemLine(mixed $line): bool
    {
        return is_string($line) && preg_match('/^\p{Han}{7}$/u', $line) === 1;
    }

    /**
     * Checks shared by published and draft poems. Original lines are always required;
     * the other fields are required only when $required (published).
     *
     * @param  array<string, mixed>  $poem
     * @return list<string>
     */
    private function contentErrors(string $at, array $poem, bool $required): array
    {
        $errors = [];
        $present = fn (string $field) => array_key_exists($field, $poem) && $poem[$field] !== null;

        $lines = $poem['lines'] ?? null;
        if (! is_array($lines) || count($lines) !== 4) {
            $errors[] = "{$at}: lines must be a list of 4";
        } else {
            foreach (array_values($lines) as $i => $line) {
                if (! self::isPoemLine($line)) {
                    $errors[] = "{$at}: line ".($i + 1).' must be exactly 7 Chinese characters with no punctuation';
                }
            }
        }

        if ($present('variants')) {
            if (! is_array($poem['variants']) || array_filter($poem['variants'], fn ($v) => ! self::isPoemLine($v)) !== []) {
                $errors[] = "{$at}: variants must be a list of 7-character lines";
            }
        }

        if ($required || $present('grade')) {
            if (! is_string($poem['grade'] ?? null) || Grade::tryFrom($poem['grade']) === null) {
                $errors[] = "{$at}: grade must be one of ".implode('、', array_column(Grade::cases(), 'value'));
            }
        }

        if ($required || $present('translation')) {
            $translation = $poem['translation']['en'] ?? null;
            if (! is_array($translation) || count($translation) !== 4 || in_array('', array_map(fn ($l) => trim((string) $l), $translation), true)) {
                $errors[] = "{$at}: translation.en must be 4 non-empty lines";
            }
        }

        if ($required || $present('explanation')) {
            foreach (['zh', 'en'] as $lang) {
                if (! is_string($poem['explanation'][$lang] ?? null) || trim($poem['explanation'][$lang]) === '') {
                    $errors[] = "{$at}: explanation.{$lang} must not be empty";
                }
            }
        }

        // CONT-REQ-009: the deities are "the gods", never a singular "God".
        $english = implode(' ', [...(array) ($poem['translation']['en'] ?? []), (string) ($poem['explanation']['en'] ?? '')]);
        if (preg_match('/\bGod\b/', $english) === 1) {
            $errors[] = "{$at}: English text must say \"the gods\", not \"God\"";
        }

        if ($required || $present('source')) {
            if (! is_string($poem['source'] ?? null) || trim($poem['source']) === '') {
                $errors[] = "{$at}: source must name where the original text comes from";
            }
        }

        if (! is_bool($poem['reviewed'] ?? null)) {
            $errors[] = "{$at}: reviewed must be true or false";
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $poem
     * @return list<string>
     */
    private function draftErrors(string $at, array $poem): array
    {
        return ($poem['reviewed'] ?? null) === false ? [] : ["{$at}: a draft cannot be reviewed yet"];
    }

    /**
     * @param  array<string, mixed>  $poem
     * @return list<string>
     */
    private function pendingErrors(string $at, array $poem): array
    {
        $errors = [];
        foreach (self::NULL_WHEN_PENDING as $field) {
            if (($poem[$field] ?? null) !== null) {
                $errors[] = "{$at}: {$field} must be null while pending";
            }
        }

        return $errors;
    }
}
