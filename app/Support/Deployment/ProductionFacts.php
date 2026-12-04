<?php

namespace App\Support\Deployment;

/**
 * What the production checks need to know about the running environment.
 * Only booleans, driver names and counts: no secret, host or credential ever
 * reaches the evaluator (DEPL-REQ-006).
 */
final readonly class ProductionFacts
{
    /**
     * @param  int|null  $pendingMigrations  null when the migrations table does not exist or cannot be read
     * @param  list<string>  $missingExtensions
     */
    public function __construct(
        public string $env,
        public bool $debug,
        public bool $keyValid,
        public bool $urlHttps,
        public string $dbDriver,
        public bool $dbReachable,
        public ?int $pendingMigrations,
        public string $sessionDriver,
        public bool $sessionSecure,
        public string $cacheDriver,
        public int $publishedPoems,
        public bool $manifestExists,
        public array $missingExtensions,
        public string $logLevel,
        public bool $trustedProxiesSet,
    ) {}
}
