<?php

namespace App\Domain\Poems;

/**
 * One poem slip (POEM-REQ-004..008, CONT-REQ-005).
 * Only published poems are shown to users; drafts and pending poems are not.
 */
final readonly class Poem
{
    /**
     * @param  list<string>|null  $lines  four seven-character lines
     * @param  list<string>  $variants  other known readings of individual lines
     * @param  list<string>|null  $translation  four English lines
     */
    public function __construct(
        public int $number,
        public string $ganzhi,
        public bool $published,
        public ?Grade $grade = null,
        public ?array $lines = null,
        public array $variants = [],
        public ?array $translation = null,
        public ?string $explanationZh = null,
        public ?string $explanationEn = null,
        public ?string $source = null,
        public bool $reviewed = false,
    ) {}

    /** @param array<string, mixed> $data a validated entry from the poem file */
    public static function fromArray(array $data): self
    {
        return new self(
            number: $data['number'],
            ganzhi: $data['ganzhi'],
            published: $data['status'] === 'published',
            grade: is_string($data['grade'] ?? null) ? Grade::tryFrom($data['grade']) : null,
            lines: $data['lines'] ?? null,
            variants: $data['variants'] ?? [],
            translation: $data['translation']['en'] ?? null,
            explanationZh: $data['explanation']['zh'] ?? null,
            explanationEn: $data['explanation']['en'] ?? null,
            source: $data['source'] ?? null,
            reviewed: (bool) ($data['reviewed'] ?? false),
        );
    }

    public function verdict(): ?Verdict
    {
        return $this->grade?->verdict();
    }
}
