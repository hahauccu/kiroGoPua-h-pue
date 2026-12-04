<?php

// Spec: .kiro/specs/deployment/requirements.md

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/** env() calls outside config/: `env(` or `\env(` not preceded by `->`, `::`, `$`, `@` or a word character. */
const DEPL_ENV_CALL = '/(?:^|[^\w>:$@\\\\])\\\\?env\s*\(/m';

/** @return list<string> repository-relative PHP and Blade files outside config/ */
function deplSourcesOutsideConfig(): array
{
    $files = [];
    foreach (['app', 'bootstrap', 'routes', 'database', 'resources/views'] as $dir) {
        foreach (File::allFiles(repoPath($dir)) as $file) {
            $path = $file->getPathname();
            // bootstrap/cache holds generated manifests, not source.
            if (str_ends_with($path, '.php') && ! str_contains($path, '/bootstrap/cache/')) {
                $files[] = substr($path, strlen(repoPath()) + 1);
            }
        }
    }

    return $files;
}

it('DEPL-REQ-014: no PHP or Blade file outside config/ calls env()', function () {
    $files = deplSourcesOutsideConfig();
    $offenders = array_values(array_filter($files, fn (string $file) => preg_match(DEPL_ENV_CALL, repoFile($file)) === 1));

    expect($files)->toContain('app/Providers/AppServiceProvider.php', 'bootstrap/app.php', 'resources/views/home.blade.php')
        ->and($offenders)->toBe([]);

    // The pattern itself: it finds real calls and ignores methods, Blade's @env and Process::env().
    expect(preg_match(DEPL_ENV_CALL, '$k = env(\'APP_KEY\');'))->toBe(1)
        ->and(preg_match(DEPL_ENV_CALL, 'return \env("X");'))->toBe(1)
        ->and(preg_match(DEPL_ENV_CALL, '$process->env([]); Process::env([]); @env(\'local\')'))->toBe(0);
});

it('DEPL-REQ-014: php artisan optimize succeeds in temporary cache paths and app:check-production then reads the cached config', function () {
    $before = scandir(repoPath('bootstrap/cache'));
    $cache = tempDir();
    mkdir($cache.'/views');

    $paths = [
        'APP_CONFIG_CACHE' => $cache.'/config.php',
        'APP_ROUTES_CACHE' => $cache.'/routes-v7.php',
        'APP_EVENTS_CACHE' => $cache.'/events.php',
        'APP_PACKAGES_CACHE' => $cache.'/packages.php',
        'APP_SERVICES_CACHE' => $cache.'/services.php',
        'VIEW_COMPILED_PATH' => $cache.'/views',
    ];
    // Explicit production values, so the developer's .env does not decide the outcome.
    $production = [
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_URL' => 'https://example.com',
        'APP_KEY' => 'base64:'.base64_encode(str_repeat('k', 32)),
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'SESSION_DRIVER' => 'database',
        'SESSION_SECURE_COOKIE' => 'true',
        'CACHE_STORE' => 'database',
        'LOG_LEVEL' => 'warning',
        'TRUSTED_PROXIES' => '127.0.0.1',
    ];

    $optimize = Process::path(repoPath())->env([...$production, ...$paths])->timeout(120)->run(['php', 'artisan', 'optimize']);

    expect($optimize->exitCode())->toBe(0, $optimize->output().$optimize->errorOutput())
        ->and(is_file($paths['APP_CONFIG_CACHE']))->toBeTrue()
        ->and(is_file($paths['APP_ROUTES_CACHE']))->toBeTrue()
        ->and(is_file($paths['APP_EVENTS_CACHE']))->toBeTrue();

    // The environment changes after caching; the cached configuration must win.
    $changed = [...$production, 'APP_ENV' => 'local', 'APP_DEBUG' => 'true', 'APP_URL' => 'http://localhost', 'SESSION_SECURE_COOKIE' => 'false'];
    $check = Process::path(repoPath())->env([...$changed, ...$paths])->timeout(120)->run(['php', 'artisan', 'app:check-production', '--json']);
    $statuses = array_column(json_decode($check->output(), true, flags: JSON_THROW_ON_ERROR)['checks'], 'status', 'key');

    expect($statuses['app.env'])->toBe('pass')
        ->and($statuses['app.debug'])->toBe('pass')
        ->and($statuses['app.url'])->toBe('pass')
        ->and($statuses['session.secure'])->toBe('pass')
        ->and($statuses['proxy.trusted'])->toBe('pass');

    // Without the cache the same changed environment fails, so the pass above came from the cache.
    unlink($paths['APP_CONFIG_CACHE']);
    $uncached = Process::path(repoPath())->env([...$changed, ...$paths])->timeout(120)->run(['php', 'artisan', 'app:check-production', '--json']);
    $statuses = array_column(json_decode($uncached->output(), true, flags: JSON_THROW_ON_ERROR)['checks'], 'status', 'key');
    expect($statuses['app.env'])->toBe('fail');

    // The repository's own bootstrap/cache is untouched.
    expect(scandir(repoPath('bootstrap/cache')))->toBe($before)
        ->and(is_file(repoPath('bootstrap/cache/config.php')))->toBeFalse()
        ->and(is_file(repoPath('bootstrap/cache/routes-v7.php')))->toBeFalse();
});
