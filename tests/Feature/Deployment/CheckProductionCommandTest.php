<?php

// Spec: .kiro/specs/deployment/requirements.md

use App\Support\Deployment\ProductionChecks;
use App\Support\Deployment\ProductionFacts;
use App\Support\Deployment\ProductionFactsCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

uses(RefreshDatabase::class);

/** @return array{exit: int, out: string} */
function deplCheck(bool $json = false): array
{
    $exit = Artisan::call('app:check-production', $json ? ['--json' => true] : []);

    return ['exit' => $exit, 'out' => Artisan::output()];
}

/** @return array<string, string> key => status from the plain output */
function deplPlainStatuses(string $out): array
{
    preg_match_all('/^(pass|warn|fail)\s+(\S+)\s/m', $out, $matches, PREG_SET_ORDER);

    $statuses = [];
    foreach ($matches as $match) {
        $statuses[$match[2]] = $match[1];
    }

    return $statuses;
}

/** @return array<string, string> key => status from the JSON output */
function deplJsonStatuses(string $out): array
{
    $data = json_decode($out, true, flags: JSON_THROW_ON_ERROR);

    return array_column($data['checks'], 'status', 'key');
}

/** The production values docs/deployment.md asks for, with a fake build manifest. */
function deplProductionConfig(): void
{
    $public = tempDir();
    mkdir($public.'/build');
    file_put_contents($public.'/build/manifest.json', '{}');
    app()->usePublicPath($public);

    config([
        'app.env' => 'production',
        'app.debug' => false,
        'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
        'app.cipher' => 'AES-256-CBC',
        'app.url' => 'https://example.com',
        'session.driver' => 'database',
        'session.secure' => true,
        'cache.default' => 'database',
        'logging.default' => 'stack',
        'logging.channels.stack.channels' => ['single'],
        'logging.channels.single.level' => 'warning',
        'trustedproxy.proxies' => '127.0.0.1',
        // DEPL-REQ-007: no third-party API settings at all.
        'services' => [],
    ]);
}

/** A collector that reports fixed facts. */
function deplFakeFacts(ProductionFacts $facts): void
{
    app()->instance(ProductionFactsCollector::class, new class($facts) extends ProductionFactsCollector
    {
        public function __construct(private readonly ProductionFacts $facts) {}

        public function collect(): ProductionFacts
        {
            return $this->facts;
        }
    });
}

function deplReadyFacts(bool $warnings, bool $debug = false): ProductionFacts
{
    return new ProductionFacts(
        env: 'production', debug: $debug, keyValid: true, urlHttps: true, dbDriver: 'mysql', dbReachable: true,
        pendingMigrations: 0, sessionDriver: 'database', sessionSecure: true, cacheDriver: 'database',
        publishedPoems: 60, manifestExists: true, missingExtensions: [],
        logLevel: $warnings ? 'debug' : 'warning', trustedProxiesSet: ! $warnings,
    );
}

it('DEPL-REQ-004: prints every key in the fixed order with a status, also as JSON, and exits 1 on a failure', function () {
    // The test environment is not production, so several checks fail.
    $plain = deplCheck();
    $json = deplCheck(json: true);

    expect($plain['exit'])->toBe(1)
        ->and($json['exit'])->toBe(1)
        ->and(array_keys(deplPlainStatuses($plain['out'])))->toBe(ProductionChecks::KEYS)
        ->and(array_keys(deplJsonStatuses($json['out'])))->toBe(ProductionChecks::KEYS)
        ->and(deplPlainStatuses($plain['out']))->toBe(deplJsonStatuses($json['out']))
        ->and(deplJsonStatuses($json['out'])['app.env'])->toBe('fail')
        ->and(json_decode($json['out'], true)['passes'])->toBeFalse();
});

it('DEPL-REQ-004: exits 0 when nothing fails, even with warnings, and 1 for a single failure', function () {
    deplFakeFacts(deplReadyFacts(warnings: true));
    $warned = deplCheck(json: true);
    expect($warned['exit'])->toBe(0)
        ->and(deplJsonStatuses($warned['out'])['log.level'])->toBe('warn')
        ->and(deplJsonStatuses($warned['out'])['proxy.trusted'])->toBe('warn')
        ->and(json_decode($warned['out'], true)['passes'])->toBeTrue()
        ->and(deplCheck()['exit'])->toBe(0);

    deplFakeFacts(deplReadyFacts(warnings: false, debug: true));
    expect(deplCheck()['exit'])->toBe(1)
        ->and(deplCheck(json: true)['exit'])->toBe(1);
});

it('DEPL-REQ-006: for any APP_KEY and database user, password and host, neither output contains them', function () {
    $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $original = config('database.default');

    Property::forAll(
        function (SeededRandomSource $rng) use ($alphabet) {
            $values = [];
            foreach (['key', 'username', 'password', 'host'] as $field) {
                $value = '';
                for ($i = $rng->int(24, 64); $i > 0; $i--) {
                    $value .= $alphabet[$rng->int(0, strlen($alphabet) - 1)];
                }
                $values[$field] = $value;
            }

            return [$values, $rng->int(0, 1) === 1];
        },
        function (array $values, bool $base64Key) use ($original) {
            // A separate connection name, so the RefreshDatabase transaction on the real one is untouched.
            config([
                'app.key' => $base64Key ? 'base64:'.$values['key'] : $values['key'],
                'database.connections.depl_probe' => [
                    ...config('database.connections.mysql'),
                    'host' => $values['host'],
                    'username' => $values['username'],
                    'password' => $values['password'],
                ],
                'database.default' => 'depl_probe',
            ]);

            try {
                $plain = deplCheck();
                $json = deplCheck(json: true);
            } finally {
                config(['database.default' => $original]);
                DB::purge('depl_probe');
            }

            foreach ($values as $value) {
                expect($plain['out'])->not->toContain($value)
                    ->and($json['out'])->not->toContain($value);
            }
            // The host is unreachable, so the connection check failed without echoing the PDO message.
            expect(deplPlainStatuses($plain['out'])['db.connection'])->toBe('fail')
                ->and(deplJsonStatuses($json['out'])['db.connection'])->toBe('fail');
        },
        runs: 25,
    );
});

it('DEPL-REQ-007: with the documented settings every check passes (MySQL) or only db.driver fails (SQLite), without any API key', function () {
    deplProductionConfig();

    $result = deplCheck(json: true);
    $statuses = deplJsonStatuses($result['out']);
    $driver = config('database.connections.'.config('database.default').'.driver');

    if (in_array($driver, ProductionChecks::PRODUCTION_DB_DRIVERS, true)) {
        expect(array_unique(array_values($statuses)))->toBe(['pass'])
            ->and($result['exit'])->toBe(0);
    } else {
        expect(array_filter($statuses, fn (string $status) => $status !== 'pass'))->toBe(['db.driver' => 'fail'])
            ->and($result['exit'])->toBe(1);
    }

    // No check is about a paid API: the keys name only framework, database, assets and proxy settings.
    expect(implode(' ', ProductionChecks::KEYS))->not->toMatch('/api|openai|anthropic|llm|services\./i');
});
