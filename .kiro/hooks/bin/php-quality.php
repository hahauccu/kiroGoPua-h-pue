<?php

declare(strict_types=1);

/*
 * H1 php-quality — PostFileSave on PHP files the agent changes.
 * Spec: .kiro/specs/kiro-automation (KIRO-REQ-009, 010, 011, 012)
 *
 * Runs Pint on the saved file and the related Pest tests. On failure it exits 1 and
 * lists the problems on STDERR, which Kiro hands to the agent to fix.
 *
 * KIRO_HOOK_DRY_RUN=1 prints the commands as JSON instead of running them (used by tests).
 */

namespace KiroHooks;

require __DIR__.'/lib.php';

const HOOK = 'php-quality';
const CHECKED_DIRS = ['app/', 'routes/', 'database/', 'config/', 'tests/'];

run(HOOK, 'PostFileSave', function () use ($argv): int {
    $start = hrtime(true);
    $path = eventPath($argv, readEvent());

    if ($path === null) {
        logUsage(HOOK, 'PostFileSave', 'error', ['ms' => elapsedMs($start)]);

        return 0;
    }

    $relative = relativePath($path);
    if (! isChecked($relative) || ! is_file(absolutePath($relative))) {
        logUsage(HOOK, 'PostFileSave', 'skip', ['path' => $relative, 'ms' => elapsedMs($start)]);

        return 0;
    }

    $tests = relatedTests($relative);
    $commands = [
        'pint' => ['vendor/bin/pint', '--test', $relative],
        'pest' => ['vendor/bin/pest', ...$tests],
    ];

    if (getenv('KIRO_HOOK_DRY_RUN') === '1') {
        echo json_encode($commands, JSON_UNESCAPED_SLASHES), "\n";

        return 0;
    }

    $problems = [];
    $pint = runCommand($commands['pint']);
    if ($pint['exit'] !== 0) {
        $problems[] = "Pint: {$relative} is not formatted. Run: vendor/bin/pint {$relative}";
    }

    $pest = runCommand($commands['pest']);
    if ($pest['exit'] !== 0) {
        $problems[] = 'Pest: '.($tests === [] ? 'the test suite' : implode(', ', $tests))." failed.\n".tail($pest['out'].$pest['err']);
    }

    $outcome = $problems === [] ? 'pass' : 'fail';
    logUsage(HOOK, 'PostFileSave', $outcome, ['path' => $relative, 'count' => count($problems), 'ms' => elapsedMs($start)]);

    if ($problems !== []) {
        fwrite(STDERR, "php-quality found problems after saving {$relative}:\n\n".implode("\n\n", $problems)."\n");

        return 1;
    }

    echo "php-quality: {$relative} passed Pint and ".($tests === [] ? 'the full test suite' : count($tests).' related test file(s)').".\n";

    return 0;
});

function isChecked(string $relative): bool
{
    if (! str_ends_with($relative, '.php')) {
        return false;
    }

    foreach (CHECKED_DIRS as $dir) {
        if (str_starts_with($relative, $dir)) {
            return true;
        }
    }

    return false;
}

/**
 * Tests to run for a saved file: the file itself when it is a test; otherwise the test
 * files that mention its class name; an empty list (the whole suite) when none do.
 *
 * @return list<string>
 */
function relatedTests(string $relative): array
{
    if (str_starts_with($relative, 'tests/') && str_ends_with($relative, 'Test.php')) {
        return [$relative];
    }

    $class = basename($relative, '.php');
    $testsDir = absolutePath('tests');
    $found = [];

    if (is_dir($testsDir) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class) === 1) {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($testsDir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $name = $file->getPathname();
            if (str_ends_with($name, 'Test.php') && preg_match('/\b'.$class.'\b/', (string) file_get_contents($name)) === 1) {
                $found[] = 'tests/'.ltrim(substr($name, strlen($testsDir)), '/');
            }
        }
    }

    sort($found);

    return $found;
}
