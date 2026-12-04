<?php

declare(strict_types=1);

/*
 * Summarise .kiro/logs/usage.jsonl for the write-up.
 * Spec: .kiro/specs/kiro-automation (KIRO-REQ-025)
 *
 *   php .kiro/hooks/bin/usage-report.php          table
 *   php .kiro/hooks/bin/usage-report.php --json   JSON
 */

namespace KiroHooks;

require __DIR__.'/lib.php';

$entries = [];
$file = usageLogPath();
foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
    $entry = json_decode($line, true);
    if (is_array($entry) && isset($entry['hook'], $entry['outcome'])) {
        $entries[] = $entry;
    }
}

$count = fn (string $hook, ?string $outcome = null) => count(array_filter(
    $entries,
    fn (array $e) => $e['hook'] === $hook && ($outcome === null || $e['outcome'] === $outcome),
));
$rate = fn (int $part, int $whole) => $whole === 0 ? null : round($part / $whole * 100, 1);

$byHook = [];
foreach ($entries as $entry) {
    $byHook[$entry['hook']] = ($byHook[$entry['hook']] ?? 0) + 1;
}
ksort($byHook);

$qualityRuns = $count('php-quality', 'pass') + $count('php-quality', 'fail');
$taskRuns = $count('task-checks', 'pass') + $count('task-checks', 'fail');
$dates = array_column($entries, 'ts');
sort($dates);

$report = [
    'period' => $dates === [] ? null : ['from' => $dates[0], 'to' => end($dates)],
    'entries' => count($entries),
    'by_hook' => $byHook,
    'php_quality' => ['checks' => $qualityRuns, 'failed' => $count('php-quality', 'fail'), 'failed_pct' => $rate($count('php-quality', 'fail'), $qualityRuns)],
    'repo_guard' => ['blocked' => $count('repo-guard', 'block'), 'allowed' => $count('repo-guard', 'allow')],
    'spec_test_skeleton' => ['generated' => $count('spec-test-skeleton', 'generated')],
    'task_checks' => ['tasks' => $taskRuns, 'passed' => $count('task-checks', 'pass'), 'passed_pct' => $rate($count('task-checks', 'pass'), $taskRuns)],
    'errors' => count(array_filter($entries, fn (array $e) => $e['outcome'] === 'error')),
];

if (in_array('--json', $argv, true)) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    exit(0);
}

$pct = fn (?float $v) => $v === null ? 'n/a' : $v.'%';
echo 'Kiro usage report', $report['period'] ? " ({$report['period']['from']} → {$report['period']['to']})" : '', "\n\n";
echo "Entries: {$report['entries']}\n";
foreach ($byHook as $hook => $n) {
    echo "  {$hook}: {$n}\n";
}
echo "\nphp-quality: {$report['php_quality']['checks']} checks, {$report['php_quality']['failed']} failed ({$pct($report['php_quality']['failed_pct'])})\n";
echo "repo-guard: {$report['repo_guard']['blocked']} blocked, {$report['repo_guard']['allowed']} allowed\n";
echo "spec-test-skeleton: {$report['spec_test_skeleton']['generated']} pending files generated\n";
echo "task-checks: {$report['task_checks']['tasks']} spec tasks, {$report['task_checks']['passed']} passed on completion ({$pct($report['task_checks']['passed_pct'])})\n";
echo "hook errors: {$report['errors']}\n";
