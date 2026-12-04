<?php

namespace App\Support\Deployment;

/**
 * One line of `app:check-production`. The message describes the rule only,
 * never a configured value (DEPL-REQ-006).
 */
final readonly class CheckResult
{
    public function __construct(
        public string $key,
        public CheckStatus $status,
        public string $message,
    ) {}

    /** @return array{key: string, status: string, message: string} */
    public function toArray(): array
    {
        return ['key' => $this->key, 'status' => $this->status->value, 'message' => $this->message];
    }
}
