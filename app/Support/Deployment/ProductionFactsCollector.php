<?php

namespace App\Support\Deployment;

use App\Domain\Poems\Poem;
use App\Domain\Poems\PoemCatalog;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Encryption\Encrypter;
use Throwable;

/**
 * Reads the running configuration and turns it into ProductionFacts.
 * Secrets are reduced to booleans here and never leave this class;
 * exception messages (which may contain a host) are swallowed (DEPL-REQ-006).
 */
class ProductionFactsCollector
{
    /** Monolog severities, most verbose first. */
    private const LOG_LEVELS = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];

    public function __construct(
        private readonly DatabaseManager $db,
        private readonly Migrator $migrator,
        private readonly PoemCatalog $catalog,
    ) {}

    public function collect(): ProductionFacts
    {
        $connection = (string) config('database.default');
        $dbReachable = $this->dbReachable();

        return new ProductionFacts(
            env: (string) config('app.env'),
            debug: (bool) config('app.debug'),
            keyValid: $this->keyValid(),
            urlHttps: str_starts_with((string) config('app.url'), 'https://'),
            dbDriver: (string) config("database.connections.{$connection}.driver"),
            dbReachable: $dbReachable,
            pendingMigrations: $dbReachable ? $this->pendingMigrations() : null,
            sessionDriver: (string) config('session.driver'),
            sessionSecure: config('session.secure') === true,
            cacheDriver: (string) config('cache.stores.'.config('cache.default').'.driver'),
            publishedPoems: $this->publishedPoems(),
            manifestExists: is_file(public_path('build/manifest.json')),
            missingExtensions: array_values(array_filter(
                ProductionChecks::REQUIRED_EXTENSIONS,
                fn (string $extension) => ! extension_loaded($extension),
            )),
            logLevel: $this->logLevel(),
            trustedProxiesSet: ! in_array(config('trustedproxy.proxies'), [null, '', []], true),
        );
    }

    private function keyValid(): bool
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = (string) base64_decode(substr($key, 7), true);
        }

        return $key !== '' && Encrypter::supported($key, (string) config('app.cipher'));
    }

    private function dbReachable(): bool
    {
        try {
            $this->db->connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function pendingMigrations(): ?int
    {
        try {
            if (! $this->migrator->repositoryExists()) {
                return null;
            }
            $files = $this->migrator->getMigrationFiles([...$this->migrator->paths(), database_path('migrations')]);
            $ran = $this->migrator->getRepository()->getRan();

            return count(array_diff(array_keys($files), $ran));
        } catch (Throwable) {
            return null;
        }
    }

    private function publishedPoems(): int
    {
        try {
            return count(array_filter($this->catalog->load(), fn (Poem $poem) => $poem->published));
        } catch (Throwable) {
            return 0;
        }
    }

    /** The most verbose level among the default channel and, for a stack, its channels. */
    private function logLevel(): string
    {
        $default = (string) config('logging.default');
        $channel = (array) config("logging.channels.{$default}");
        $names = ($channel['driver'] ?? null) === 'stack' ? (array) ($channel['channels'] ?? []) : [$default];

        $levels = [];
        foreach ($names as $name) {
            $level = strtolower((string) config('logging.channels.'.$name.'.level', 'debug'));
            $levels[] = in_array($level, self::LOG_LEVELS, true) ? $level : 'debug';
        }

        usort($levels, fn (string $a, string $b) => array_search($a, self::LOG_LEVELS, true) <=> array_search($b, self::LOG_LEVELS, true));

        return $levels[0] ?? 'debug';
    }
}
