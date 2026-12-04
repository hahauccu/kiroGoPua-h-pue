<?php

declare(strict_types=1);

/*
 * H6 poem-validate — PostFileSave on resources/poems/*.json.
 * Spec: .kiro/specs/poem-catalog (POEM-REQ-010)
 *
 * Runs `php artisan poems:validate <set>`. On errors it exits 1 and hands them to the agent.
 * KIRO_HOOK_DRY_RUN=1 prints the command instead of running it.
 */

namespace KiroHooks;

require __DIR__.'/lib.php';

const HOOK = 'poem-validate';

run(HOOK, 'PostFileSave', function () use ($argv): int {
    $start = hrtime(true);
    $path = eventPath($argv, readEvent());

    if ($path === null) {
        logUsage(HOOK, 'PostFileSave', 'error', ['ms' => elapsedMs($start)]);

        return 0;
    }

    $relative = relativePath($path);
    if (preg_match('#^resources/poems/([a-z0-9-]+)\.json$#', $relative, $m) !== 1) {
        logUsage(HOOK, 'PostFileSave', 'skip', ['path' => $relative, 'ms' => elapsedMs($start)]);

        return 0;
    }

    $command = ['php', 'artisan', 'poems:validate', $m[1], '--no-interaction'];
    if (getenv('KIRO_HOOK_DRY_RUN') === '1') {
        echo json_encode($command), "\n";

        return 0;
    }

    $result = runCommand($command);
    $outcome = $result['exit'] === 0 ? 'pass' : 'fail';
    logUsage(HOOK, 'PostFileSave', $outcome, ['path' => $relative, 'ms' => elapsedMs($start)]);

    if ($outcome === 'fail') {
        fwrite(STDERR, "poem-validate: {$relative} has errors. Fix them before continuing:\n".tail($result['out'].$result['err'])."\n");

        return 1;
    }

    echo tail($result['out'], 1), "\n";

    return 0;
});
