<?php

declare(strict_types=1);

/*
 * H2 repo-guard — PreToolUse on write tools.
 * Spec: .kiro/specs/kiro-automation (KIRO-REQ-013, 014, 015)
 *
 * Exit 2 blocks the tool call and sends STDERR to the agent:
 *   - writing .env or .env.* (except .env.example), because the repository is public;
 *   - a .gitignore change that would make anything under .kiro/ ignored.
 * Anything it cannot decide is allowed (exit 0).
 */

namespace KiroHooks;

require __DIR__.'/lib.php';

const HOOK = 'repo-guard';

run(HOOK, 'PreToolUse', function (): int {
    $start = hrtime(true);
    $event = readEvent();
    $tool = is_string($event['tool_name'] ?? null) ? $event['tool_name'] : '';
    $input = is_array($event['tool_input'] ?? null) ? $event['tool_input'] : [];
    $path = eventPath([], $event);

    if ($event === null || $path === null) {
        logUsage(HOOK, 'PreToolUse', 'error', ['tool' => $tool, 'ms' => elapsedMs($start)]);

        return 0;
    }

    $relative = relativePath($path);
    $name = basename($relative);

    if (preg_match('/^\.env(\..+)?$/', $name) === 1 && $name !== '.env.example') {
        logUsage(HOOK, 'PreToolUse', 'block', ['tool' => $tool, 'path' => $relative, 'ms' => elapsedMs($start)]);
        fwrite(STDERR, "repo-guard: blocked writing {$relative}. This repository is public; secrets belong in your local .env, which the agent never edits. Put placeholders in .env.example instead.\n");

        return 2;
    }

    if ($name === '.gitignore' && ($relative === '.gitignore' || str_starts_with($relative, '.kiro/'))) {
        $after = contentAfter($tool, $input, absolutePath($relative));
        if ($after !== null) {
            $ignored = kiroPathsIgnoredBy($relative, $after);
            if ($ignored !== []) {
                logUsage(HOOK, 'PreToolUse', 'block', ['tool' => $tool, 'path' => $relative, 'ms' => elapsedMs($start)]);
                fwrite(STDERR, "repo-guard: blocked this change to {$relative}. It would make git ignore: ".implode(', ', array_slice($ignored, 0, 5)).". Everything under .kiro/ must stay in git (BOOT-REQ-016).\n");

                return 2;
            }
        }
    }

    logUsage(HOOK, 'PreToolUse', 'allow', ['tool' => $tool, 'path' => $relative, 'ms' => elapsedMs($start)]);

    return 0;
});

/** File content after the write tool runs, or null when it cannot be worked out. */
function contentAfter(string $tool, array $input, string $file): ?string
{
    if (isset($input['text']) && is_string($input['text'])) {
        $current = is_file($file) ? (string) file_get_contents($file) : '';

        return str_contains($tool, 'append') ? $current.$input['text'] : $input['text'];
    }

    if (isset($input['oldStr'], $input['newStr']) && is_string($input['oldStr']) && is_string($input['newStr'])) {
        if (! is_file($file)) {
            return null;
        }
        $current = (string) file_get_contents($file);

        return ($input['replace_all'] ?? false) === true
            ? str_replace($input['oldStr'], $input['newStr'], $current)
            : preg_replace('/'.preg_quote($input['oldStr'], '/').'/', addcslashes($input['newStr'], '\\$'), $current, 1);
    }

    return null;
}

/**
 * Which .kiro paths git would ignore with this .gitignore content, checked by git itself
 * in a scratch repository (global excludes disabled).
 *
 * @return list<string>
 */
function kiroPathsIgnoredBy(string $gitignorePath, string $content): array
{
    $scratch = sys_get_temp_dir().'/kiro-guard-'.bin2hex(random_bytes(6));
    mkdir($scratch.'/'.dirname($gitignorePath), 0777, true);
    file_put_contents($scratch.'/'.$gitignorePath, $content);

    $paths = PROBE_PATHS;
    $kiro = absolutePath('.kiro');
    if (is_dir($kiro)) {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($kiro, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $paths[] = '.kiro/'.ltrim(substr($file->getPathname(), strlen($kiro)), '/');
        }
    }

    $git = fn (array $args, string $stdin = '') => (function () use ($args, $stdin, $scratch) {
        $process = proc_open(['git', '-c', 'core.excludesFile=/dev/null', ...$args], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $scratch);
        fwrite($pipes[0], $stdin);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return (string) $out;
    })();

    $git(['init', '-q']);
    $out = $git(['check-ignore', '--no-index', '--stdin'], implode("\n", array_unique($paths))."\n");
    exec('rm -rf '.escapeshellarg($scratch));

    return array_values(array_filter(explode("\n", trim($out))));
}
