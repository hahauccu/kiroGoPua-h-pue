<?php

declare(strict_types=1);

/*
 * Shared helpers for the Kiro hook scripts in this directory.
 * Spec: .kiro/specs/kiro-automation (KIRO-REQ-007, 021, 023, 024)
 *
 * Environment overrides (used by the Pest tests to work in a temp directory):
 *   KIRO_REPO_ROOT  repository root (default: three levels above this file)
 *   KIRO_USAGE_LOG  usage log file (default: .kiro/logs/usage.jsonl)
 */

namespace KiroHooks;

use Throwable;

/** Paths that future specs will create; a .gitignore must never ignore them (BOOT-REQ-016). */
const PROBE_PATHS = [
    '.kiro/hooks/probe.json',
    '.kiro/skills/probe/SKILL.md',
    '.kiro/steering/probe.md',
    '.kiro/specs/probe/tasks.md',
    '.kiro/settings/mcp.json',
    '.kiro/logs/probe.log',
];

/** Fields allowed in a usage log line. Nothing else is ever written (KIRO-REQ-024). */
const LOG_FIELDS = ['ts', 'hook', 'event', 'tool', 'path', 'outcome', 'ms', 'count'];

function repoRoot(): string
{
    $env = getenv('KIRO_REPO_ROOT');
    $root = ($env !== false && $env !== '') ? $env : dirname(__DIR__, 3);

    return rtrim(realpath($root) ?: $root, DIRECTORY_SEPARATOR);
}

function usageLogPath(): string
{
    $env = getenv('KIRO_USAGE_LOG');

    return ($env !== false && $env !== '') ? $env : repoRoot().'/.kiro/logs/usage.jsonl';
}

/** The hook event JSON from STDIN, or null when STDIN is empty or not valid JSON. */
function readEvent(): ?array
{
    if (function_exists('posix_isatty') && posix_isatty(STDIN)) {
        return null;
    }

    $raw = stream_get_contents(STDIN);
    if ($raw === false || trim($raw) === '') {
        return null;
    }

    $event = json_decode($raw, true);

    return is_array($event) ? $event : null;
}

/**
 * The file path a hook is about: the first command-line argument ({{filePath}}),
 * otherwise a path field from the event. The payload fields are not fully
 * documented, so several common names are accepted.
 */
function eventPath(array $argv, ?array $event): ?string
{
    $arg = $argv[1] ?? '';
    if ($arg !== '' && ! str_contains($arg, '{{')) {
        return $arg;
    }

    foreach ([['tool_input', 'path'], ['tool_input', 'file_path'], ['file_path'], ['path']] as $keys) {
        $value = $event;
        foreach ($keys as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (is_string($value) && $value !== '') {
            return $value;
        }
    }

    return null;
}

/** Repository-relative path; '(outside)' for anything outside the repository. */
function relativePath(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }

    if (! str_starts_with($path, '/')) {
        return ltrim(preg_replace('#^(\./)+#', '', $path) ?? $path, '/');
    }

    $root = repoRoot();
    $real = realpath($path);
    if ($real === false) {
        // The file (or its folders) may not exist yet: resolve the nearest existing ancestor.
        $ancestor = $path;
        $rest = '';
        while ($ancestor !== '/' && $ancestor !== '.' && realpath($ancestor) === false) {
            $rest = '/'.basename($ancestor).$rest;
            $ancestor = dirname($ancestor);
        }
        $resolved = realpath($ancestor);
        $real = $resolved === false ? $path : rtrim($resolved, '/').$rest;
    }

    return str_starts_with($real, $root.'/') ? substr($real, strlen($root) + 1) : '(outside)';
}

/** Absolute path inside the repository for a repository-relative path. */
function absolutePath(string $relative): string
{
    return repoRoot().'/'.$relative;
}

/** Append one line to the usage log. Never throws. */
function logUsage(string $hook, string $event, string $outcome, array $extra = []): void
{
    try {
        $line = ['ts' => gmdate('Y-m-d\TH:i:s\Z'), 'hook' => $hook, 'event' => $event, 'tool' => '', 'path' => '', 'outcome' => $outcome];
        foreach ($extra as $key => $value) {
            if (in_array($key, LOG_FIELDS, true) && ! in_array($key, ['ts', 'hook', 'event', 'outcome'], true)) {
                $line[$key] = $key === 'path' ? relativePath((string) $value) : $value;
            }
        }

        $file = usageLogPath();
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
    } catch (Throwable) {
        // Logging must never break the agent's work.
    }
}

/** Milliseconds since $start (from hrtime(true)). */
function elapsedMs(int|float $start): int
{
    return (int) round((hrtime(true) - $start) / 1_000_000);
}

/**
 * Run a command in the repository root with STDIN closed.
 *
 * @param  list<string>  $command
 * @return array{exit: int, out: string, err: string}
 */
function runCommand(array $command): array
{
    $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, repoRoot());
    if (! is_resource($process)) {
        return ['exit' => 127, 'out' => '', 'err' => 'could not start '.implode(' ', $command)];
    }

    $out = stream_get_contents($pipes[1]) ?: '';
    $err = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);

    return ['exit' => proc_close($process), 'out' => $out, 'err' => $err];
}

/** Last $lines lines of a text. */
function tail(string $text, int $lines = 30): string
{
    $all = preg_split('/\R/u', rtrim($text)) ?: [];

    return implode("\n", array_slice($all, -$lines));
}

/**
 * Run a hook's main function. Any unexpected error is logged and the hook exits 0,
 * so a broken hook never blocks or fails the agent's work (KIRO-REQ-007).
 *
 * @param  callable(): int  $main
 */
function run(string $hook, string $event, callable $main): never
{
    try {
        exit($main());
    } catch (Throwable) {
        logUsage($hook, $event, 'error');
        exit(0);
    }
}
