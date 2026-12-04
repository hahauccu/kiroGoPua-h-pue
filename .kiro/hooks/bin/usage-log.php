<?php

declare(strict_types=1);

/*
 * H5 usage-log — the data source for the write-up's numbers.
 * Spec: .kiro/specs/kiro-automation (KIRO-REQ-021, 022, 024)
 *
 *   usage-log.php tool   PostToolUse (write, shell): logs tool name and file path only
 *   usage-log.php stop   Stop: logs the end of an agent turn
 *   usage-log.php task   PostTaskExec: runs `composer lint` and `composer test`, logs the
 *                        result, exits 1 with the failures on STDERR so the agent sees them
 *
 * KIRO_HOOK_DRY_RUN=1 prints the task commands instead of running them.
 * KIRO_TASK_CHECKS (JSON list of commands) replaces the task commands (used by tests).
 */

namespace KiroHooks;

require __DIR__.'/lib.php';

$mode = $argv[1] ?? '';

run('usage-log', $mode, function () use ($mode): int {
    $start = hrtime(true);
    $event = readEvent();

    return match ($mode) {
        'tool' => logTool($event, $start),
        'stop' => logStop($start),
        'task' => taskChecks($start),
        default => (function () use ($start) {
            logUsage('usage-log', 'unknown', 'error', ['ms' => elapsedMs($start)]);

            return 0;
        })(),
    };
});

function logTool(?array $event, int|float $start): int
{
    $tool = is_string($event['tool_name'] ?? null) ? $event['tool_name'] : '';
    // Only the path is kept from the tool input; commands, text and replacements never are.
    $path = $event === null ? null : eventPath([], ['tool_input' => $event['tool_input'] ?? null]);

    logUsage('usage-log', 'PostToolUse', $event === null ? 'error' : 'logged', ['tool' => $tool, 'path' => $path, 'ms' => elapsedMs($start)]);

    return 0;
}

function logStop(int|float $start): int
{
    logUsage('usage-log', 'Stop', 'logged', ['ms' => elapsedMs($start)]);

    return 0;
}

function taskChecks(int|float $start): int
{
    $override = getenv('KIRO_TASK_CHECKS');
    $commands = ($override !== false && $override !== '')
        ? json_decode($override, true)
        : ['lint' => ['composer', 'lint', '--no-interaction'], 'test' => ['composer', 'test', '--no-interaction']];

    if (getenv('KIRO_HOOK_DRY_RUN') === '1') {
        echo json_encode($commands, JSON_UNESCAPED_SLASHES), "\n";

        return 0;
    }

    $failures = [];
    foreach ($commands as $name => $command) {
        $result = runCommand($command);
        if ($result['exit'] !== 0) {
            $failures[] = "{$name} failed:\n".tail($result['out'].$result['err']);
        }
    }

    logUsage('task-checks', 'PostTaskExec', $failures === [] ? 'pass' : 'fail', ['count' => count($failures), 'ms' => elapsedMs($start)]);

    if ($failures !== []) {
        fwrite(STDERR, "task-checks: the spec task finished but checks failed. Fix these before the next task:\n\n".implode("\n\n", $failures)."\n");

        return 1;
    }

    echo "task-checks: composer lint and composer test passed.\n";

    return 0;
}
