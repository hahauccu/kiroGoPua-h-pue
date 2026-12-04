<?php

namespace App\Support\Deployment;

/**
 * Pure rules for `app:check-production` (DEPL-REQ-004, DEPL-REQ-005).
 * Only facts come in, so no configured secret can end up in a message.
 */
final class ProductionChecks
{
    /** Fixed output order; docs/deployment.md lists exactly these keys (DEPL-REQ-002). */
    public const KEYS = [
        'app.env',
        'app.debug',
        'app.key',
        'app.url',
        'db.driver',
        'db.connection',
        'db.migrations',
        'session.driver',
        'session.secure',
        'cache.store',
        'poems.published',
        'assets.manifest',
        'php.extensions',
        'log.level',
        'proxy.trusted',
    ];

    /** Laravel 12 server requirements plus the MySQL driver. */
    public const REQUIRED_EXTENSIONS = [
        'ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl',
        'pcre', 'pdo', 'pdo_mysql', 'session', 'tokenizer', 'xml',
    ];

    public const PRODUCTION_DB_DRIVERS = ['mysql', 'mariadb'];

    /** Cookie sessions can be replayed to undo the three-draw limit. */
    public const UNSAFE_SESSION_DRIVERS = ['array', 'cookie'];

    /** throttle:ritual needs a counter that survives the request. */
    public const UNSAFE_CACHE_DRIVERS = ['array', 'null'];

    public const EXPECTED_POEMS = 60;

    /** @return list<CheckResult> in the order of KEYS */
    public static function evaluate(ProductionFacts $facts): array
    {
        $fail = CheckStatus::Fail;
        $warn = CheckStatus::Warn;

        $rules = [
            'app.env' => [$facts->env !== 'production', $fail, 'APP_ENV must be production.'],
            'app.debug' => [$facts->debug, $fail, 'APP_DEBUG must be false.'],
            'app.key' => [! $facts->keyValid, $fail, 'APP_KEY must be set to a key that matches the configured cipher (php artisan key:generate).'],
            'app.url' => [! $facts->urlHttps, $fail, 'APP_URL must start with https://.'],
            'db.driver' => [! in_array($facts->dbDriver, self::PRODUCTION_DB_DRIVERS, true), $fail, 'The default database connection must use the mysql or mariadb driver.'],
            'db.connection' => [! $facts->dbReachable, $fail, 'The default database connection must accept a connection.'],
            'db.migrations' => [$facts->pendingMigrations !== 0, $fail, 'The migrations table must exist and every migration must have run (php artisan migrate --force).'],
            'session.driver' => [in_array($facts->sessionDriver, self::UNSAFE_SESSION_DRIVERS, true), $fail, 'SESSION_DRIVER must not be array or cookie; use database.'],
            'session.secure' => [! $facts->sessionSecure, $fail, 'SESSION_SECURE_COOKIE must be true.'],
            'cache.store' => [in_array($facts->cacheDriver, self::UNSAFE_CACHE_DRIVERS, true), $fail, 'The default cache store must not use the array or null driver; use database.'],
            'poems.published' => [$facts->publishedPoems !== self::EXPECTED_POEMS, $fail, 'The default poem set must have exactly 60 published poems.'],
            'assets.manifest' => [! $facts->manifestExists, $fail, 'public/build/manifest.json must exist (npm run build).'],
            'php.extensions' => [$facts->missingExtensions !== [], $fail, $facts->missingExtensions === []
                ? 'All required PHP extensions are loaded.'
                : 'Missing PHP extensions: '.implode(', ', $facts->missingExtensions).'.'],
            'log.level' => [$facts->logLevel === 'debug', $warn, 'LOG_LEVEL should not be debug in production.'],
            'proxy.trusted' => [! $facts->trustedProxiesSet, $warn, 'TRUSTED_PROXIES is not set; behind a proxy every visitor would share one rate limit.'],
        ];

        $results = [];
        foreach (self::KEYS as $key) {
            [$broken, $status, $message] = $rules[$key];
            $results[] = new CheckResult($key, $broken ? $status : CheckStatus::Pass, $message);
        }

        return $results;
    }

    /** @param list<CheckResult> $results */
    public static function passes(array $results): bool
    {
        foreach ($results as $result) {
            if ($result->status === CheckStatus::Fail) {
                return false;
            }
        }

        return true;
    }
}
