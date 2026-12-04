<?php

// Spec: .kiro/specs/deployment/requirements.md

use App\Support\Deployment\CheckResult;
use App\Support\Deployment\CheckStatus;
use App\Support\Deployment\ProductionChecks;
use App\Support\Deployment\ProductionFacts;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

/** @param list<mixed> $values */
function deplPick(SeededRandomSource $rng, array $values): mixed
{
    return $values[$rng->int(0, count($values) - 1)];
}

function deplWord(SeededRandomSource $rng): string
{
    $letters = 'abcdefghijklmnopqrstuvwxyz';
    $word = '';
    for ($i = $rng->int(1, 12); $i > 0; $i--) {
        $word .= $letters[$rng->int(0, 25)];
    }

    return $word;
}

/** Mixes good and bad values for every fact. */
function deplFacts(SeededRandomSource $rng): ProductionFacts
{
    $extensions = ProductionChecks::REQUIRED_EXTENSIONS;
    $missing = [];
    if ($rng->int(0, 2) === 0) {
        foreach ($extensions as $extension) {
            if ($rng->int(0, 4) === 0) {
                $missing[] = $extension;
            }
        }
    }

    return new ProductionFacts(
        env: deplPick($rng, ['production', 'production', 'local', 'staging', 'testing', 'Production', deplWord($rng)]),
        debug: $rng->int(0, 2) === 0,
        keyValid: $rng->int(0, 3) !== 0,
        urlHttps: $rng->int(0, 3) !== 0,
        dbDriver: deplPick($rng, ['mysql', 'mariadb', 'mysql', 'sqlite', 'pgsql', 'sqlsrv', deplWord($rng)]),
        dbReachable: $rng->int(0, 3) !== 0,
        pendingMigrations: deplPick($rng, [null, 0, 0, 0, $rng->int(1, 120)]),
        sessionDriver: deplPick($rng, ['database', 'database', 'file', 'redis', 'array', 'cookie', 'memcached', deplWord($rng)]),
        sessionSecure: $rng->int(0, 3) !== 0,
        cacheDriver: deplPick($rng, ['database', 'database', 'file', 'redis', 'array', 'null', 'memcached', deplWord($rng)]),
        publishedPoems: deplPick($rng, [60, 60, 60, 0, 59, 61, $rng->int(0, 120)]),
        manifestExists: $rng->int(0, 3) !== 0,
        missingExtensions: $missing,
        logLevel: deplPick($rng, ['debug', 'info', 'notice', 'warning', 'error', 'critical']),
        trustedProxiesSet: $rng->int(0, 1) === 0,
    );
}

/**
 * Independent rule model written from DEPL-REQ-005: key => [fail?, warn?].
 *
 * @return array<string, string>
 */
function deplExpected(ProductionFacts $f): array
{
    $model = [
        'app.env' => ['fail', $f->env !== 'production'],
        'app.debug' => ['fail', $f->debug === true],
        'app.key' => ['fail', $f->keyValid === false],
        'app.url' => ['fail', $f->urlHttps === false],
        'db.driver' => ['fail', ! ($f->dbDriver === 'mysql' || $f->dbDriver === 'mariadb')],
        'db.connection' => ['fail', $f->dbReachable === false],
        'db.migrations' => ['fail', $f->pendingMigrations === null || $f->pendingMigrations > 0],
        'session.driver' => ['fail', $f->sessionDriver === 'array' || $f->sessionDriver === 'cookie'],
        'session.secure' => ['fail', $f->sessionSecure === false],
        'cache.store' => ['fail', $f->cacheDriver === 'array' || $f->cacheDriver === 'null'],
        'poems.published' => ['fail', $f->publishedPoems !== 60],
        'assets.manifest' => ['fail', $f->manifestExists === false],
        'php.extensions' => ['fail', count($f->missingExtensions) > 0],
        'log.level' => ['warn', $f->logLevel === 'debug'],
        'proxy.trusted' => ['warn', $f->trustedProxiesSet === false],
    ];

    return array_map(fn (array $rule) => $rule[1] ? $rule[0] : 'pass', $model);
}

it('DEPL-REQ-005: for any combination of facts the evaluator matches an independent rule model', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [deplFacts($rng)],
        function (ProductionFacts $facts) {
            $results = ProductionChecks::evaluate($facts);
            $actual = [];
            foreach ($results as $result) {
                $actual[$result->key] = $result->status->value;
            }
            $expected = deplExpected($facts);

            expect($actual)->toBe($expected)
                ->and(ProductionChecks::passes($results))->toBe(! in_array('fail', $expected, true));
        },
        runs: 500,
    );
});

it('DEPL-REQ-004: results come in the fixed key order with one status each', function () {
    Property::forAll(
        fn (SeededRandomSource $rng) => [deplFacts($rng)],
        fn (ProductionFacts $facts) => array_map(fn (CheckResult $r) => $r->key, ProductionChecks::evaluate($facts)) === ProductionChecks::KEYS,
        runs: 50,
    );

    expect(ProductionChecks::KEYS)->toHaveCount(15)->toBe(array_values(array_unique(ProductionChecks::KEYS)));
});

it('DEPL-REQ-005: a fully production-ready set of facts passes with no warnings', function () {
    $facts = new ProductionFacts(
        env: 'production', debug: false, keyValid: true, urlHttps: true, dbDriver: 'mysql', dbReachable: true,
        pendingMigrations: 0, sessionDriver: 'database', sessionSecure: true, cacheDriver: 'database',
        publishedPoems: 60, manifestExists: true, missingExtensions: [], logLevel: 'warning', trustedProxiesSet: true,
    );

    $results = ProductionChecks::evaluate($facts);

    expect(array_values(array_unique(array_map(fn (CheckResult $r) => $r->status->value, $results))))->toBe([CheckStatus::Pass->value])
        ->and(ProductionChecks::passes($results))->toBeTrue();
});

it('DEPL-REQ-006: missing extensions are named but messages contain nothing else from the facts', function () {
    $facts = new ProductionFacts(
        env: 'secretenvname', debug: true, keyValid: false, urlHttps: false, dbDriver: 'secretdriver', dbReachable: false,
        pendingMigrations: 7, sessionDriver: 'secretsession', sessionSecure: false, cacheDriver: 'secretcache',
        publishedPoems: 13, manifestExists: false, missingExtensions: ['pdo_mysql', 'intl'], logLevel: 'debug', trustedProxiesSet: false,
    );

    $messages = implode("\n", array_map(fn (CheckResult $r) => $r->message, ProductionChecks::evaluate($facts)));

    expect($messages)->toContain('pdo_mysql, intl')
        ->not->toContain('secret')
        ->not->toContain('13');
});
