<?php

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the Laravel application through Tests\TestCase.
| Unit tests stay framework-free and use Pest's default test case.
|
*/

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/** Absolute path inside the repository root. */
function repoPath(string $path = ''): string
{
    return dirname(__DIR__).($path === '' ? '' : DIRECTORY_SEPARATOR.$path);
}

/** Contents of a file in the repository. */
function repoFile(string $path): string
{
    return file_get_contents(repoPath($path));
}

/** Decoded JSON file in the repository. */
function repoJson(string $path): array
{
    return json_decode(repoFile($path), true, flags: JSON_THROW_ON_ERROR);
}

/** A fresh temporary directory, removed at the end of the PHP process. */
function tempDir(): string
{
    $dir = sys_get_temp_dir().'/kiro-hook-test-'.bin2hex(random_bytes(6));
    mkdir($dir, 0777, true);
    register_shutdown_function(fn () => exec('rm -rf '.escapeshellarg($dir)));

    return $dir;
}

/**
 * Run a Kiro hook script the way Kiro does: event JSON on STDIN, optional arguments.
 * KIRO_REPO_ROOT and KIRO_USAGE_LOG point at $root, so tests never touch the real log.
 *
 * @param  array<string, string>  $env
 * @return array{exit: int, out: string, err: string, log: list<array<string, mixed>>}
 */
function runHook(string $script, string $root, array|string|null $event = null, array $args = [], array $env = []): array
{
    $log = $root.'/.kiro/logs/usage.jsonl';
    $input = is_array($event) ? json_encode($event) : (string) $event;

    $result = Process::path($root)
        ->env(['KIRO_REPO_ROOT' => $root, 'KIRO_USAGE_LOG' => $log, ...$env])
        ->input($input)
        ->timeout(120)
        ->run(['php', repoPath('.kiro/hooks/bin/'.$script), ...$args]);

    $lines = is_file($log) ? array_filter(explode("\n", trim((string) file_get_contents($log)))) : [];

    return [
        'exit' => $result->exitCode(),
        'out' => $result->output(),
        'err' => $result->errorOutput(),
        'log' => array_values(array_map(fn (string $line) => json_decode($line, true), $lines)),
    ];
}
