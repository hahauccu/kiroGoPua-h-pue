<?php

namespace App\Domain\Ritual;

use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

/**
 * One ritual round as an immutable value (RITE-REQ-001..013).
 *
 * Transitions never produce randomness themselves: the stick and the throw are
 * passed in, so the rules can be checked exhaustively.
 */
final readonly class RitualState
{
    public const MAX_DRAWS = 3;

    private function __construct(
        public RitualPhase $phase,
        public int $draws = 0,
        public ?Stick $stick = null,
        public ?BlockThrow $lastThrow = null,
        public ?DateTimeImmutable $confirmedAt = null,
    ) {}

    public static function idle(): self
    {
        return new self(RitualPhase::Idle);
    }

    /** RITE-REQ-001: a fresh round, whatever came before. */
    public function start(): self
    {
        return new self(RitualPhase::Meditating);
    }

    /** RITE-REQ-011 */
    public function leave(): self
    {
        return self::idle();
    }

    public function canDraw(): bool
    {
        return in_array($this->phase, [RitualPhase::Meditating, RitualPhase::Failed], true)
            && $this->draws < self::MAX_DRAWS;
    }

    public function canThrow(): bool
    {
        return $this->phase === RitualPhase::AwaitingThrow;
    }

    /** RITE-REQ-002, RITE-REQ-003 */
    public function withDraw(Stick $stick): self
    {
        if (! $this->canDraw()) {
            throw InvalidRitualAction::for('draw a stick', $this->phase);
        }

        return new self(RitualPhase::AwaitingThrow, $this->draws + 1, $stick);
    }

    /** RITE-REQ-004..007 */
    public function withThrow(BlockThrow $throw, DateTimeImmutable $now): self
    {
        if (! $this->canThrow()) {
            throw InvalidRitualAction::for('throw the moon blocks', $this->phase);
        }

        return match (true) {
            $throw->outcome->isSuccess() => new self(RitualPhase::Confirmed, $this->draws, $this->stick, $throw, $now),
            ! $throw->outcome->consumesAttempt() => new self(RitualPhase::AwaitingThrow, $this->draws, $this->stick, $throw),
            $this->draws < self::MAX_DRAWS => new self(RitualPhase::Failed, $this->draws, $this->stick, $throw),
            default => new self(RitualPhase::Exhausted, $this->draws, $this->stick, $throw),
        };
    }

    /** RITE-REQ-008: the stick whose poem may be shown, only after a divine yes. */
    public function revealableStick(): ?Stick
    {
        return $this->phase === RitualPhase::Confirmed ? $this->stick : null;
    }

    public function drawsLeft(): int
    {
        return in_array($this->phase, [RitualPhase::Idle, RitualPhase::Confirmed, RitualPhase::Exhausted], true)
            ? 0
            : self::MAX_DRAWS - $this->draws;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'phase' => $this->phase->value,
            'draws' => $this->draws,
            'stick' => $this->stick?->number,
            'throw' => $this->lastThrow === null ? null : ['left' => $this->lastThrow->left->value, 'right' => $this->lastThrow->right->value],
            'confirmed_at' => $this->confirmedAt?->format(DateTimeInterface::ATOM),
        ];
    }

    /**
     * Rebuild a state from session data. Anything incomplete or inconsistent
     * becomes idle (RITE-REQ-013).
     */
    public static function fromArray(mixed $data): self
    {
        if (! is_array($data)) {
            return self::idle();
        }

        try {
            $phase = RitualPhase::from((string) ($data['phase'] ?? ''));
            $draws = $data['draws'] ?? null;
            $stick = isset($data['stick']) ? new Stick((int) $data['stick']) : null;
            $throw = isset($data['throw']) ? new BlockThrow(BlockFace::from($data['throw']['left']), BlockFace::from($data['throw']['right'])) : null;
            $confirmedAt = isset($data['confirmed_at']) ? new DateTimeImmutable($data['confirmed_at']) : null;
        } catch (Throwable) {
            return self::idle();
        }

        $state = new self($phase, is_int($draws) ? $draws : -1, $stick, $throw, $confirmedAt);

        return $state->isConsistent() ? $state : self::idle();
    }

    private function isConsistent(): bool
    {
        if ($this->draws < 0 || $this->draws > self::MAX_DRAWS) {
            return false;
        }

        $outcome = $this->lastThrow?->outcome;

        return match ($this->phase) {
            RitualPhase::Idle, RitualPhase::Meditating => $this->draws === 0 && $this->stick === null && $this->lastThrow === null && $this->confirmedAt === null,
            RitualPhase::AwaitingThrow => $this->draws >= 1 && $this->stick !== null && $this->confirmedAt === null && ($outcome === null || $outcome === ThrowOutcome::Li),
            RitualPhase::Failed => $this->draws >= 1 && $this->draws < self::MAX_DRAWS && $this->stick !== null && $this->confirmedAt === null && in_array($outcome, [ThrowOutcome::Xiao, ThrowOutcome::Yin], true),
            RitualPhase::Exhausted => $this->draws === self::MAX_DRAWS && $this->stick !== null && $this->confirmedAt === null && in_array($outcome, [ThrowOutcome::Xiao, ThrowOutcome::Yin], true),
            RitualPhase::Confirmed => $this->draws >= 1 && $this->stick !== null && $this->confirmedAt !== null && $outcome === ThrowOutcome::Sheng,
        };
    }
}
