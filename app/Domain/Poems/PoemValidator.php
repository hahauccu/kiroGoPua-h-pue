<?php

namespace App\Domain\Poems;

use App\Domain\Ritual\Stick;

/**
 * Checks a decoded poem file (POEM-REQ-003..009). Returns readable error messages.
 */
final class PoemValidator
{
    private const NULL_WHEN_PENDING = ['grade', 'lines', 'translation', 'explanation', 'source'];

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
                'published' => $this->publishedErrors($at, $poem),
                'pending' => $this->pendingErrors($at, $poem),
                default => ["{$at}: status must be \"published\" or \"pending\""],
            }];
        }

        return $errors;
    }

    /**
     * Poem numbers that are still pending or not yet reviewed.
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

    /**
     * @param  array<string, mixed>  $poem
     * @return list<string>
     */
    private function publishedErrors(string $at, array $poem): array
    {
        $errors = [];
        $lines = $poem['lines'] ?? null;

        if (! is_array($lines) || count($lines) !== 4) {
            $errors[] = "{$at}: lines must be a list of 4";
        } else {
            foreach (array_values($lines) as $i => $line) {
                if (! is_string($line) || preg_match('/^\p{Han}{7}$/u', $line) !== 1) {
                    $errors[] = "{$at}: line ".($i + 1).' must be exactly 7 Chinese characters with no punctuation';
                }
            }
        }

        if (! is_string($poem['grade'] ?? null) || Grade::tryFrom($poem['grade']) === null) {
            $errors[] = "{$at}: grade must be one of ".implode('、', array_column(Grade::cases(), 'value'));
        }

        $translation = $poem['translation']['en'] ?? null;
        if (! is_array($translation) || count($translation) !== 4 || in_array('', array_map('trim', array_map('strval', $translation)), true)) {
            $errors[] = "{$at}: translation.en must be 4 non-empty lines";
        }

        foreach (['zh', 'en'] as $lang) {
            if (! is_string($poem['explanation'][$lang] ?? null) || trim($poem['explanation'][$lang]) === '') {
                $errors[] = "{$at}: explanation.{$lang} must not be empty";
            }
        }

        if (! is_string($poem['source'] ?? null) || trim($poem['source']) === '') {
            $errors[] = "{$at}: source must name where the original text comes from";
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
