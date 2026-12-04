<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md
// The repository is public and the .kiro directory is judged, so these rules are enforced by tests.

use Illuminate\Support\Facades\Process;

/** Paths (relative to the repo root) that git would ignore, out of the given candidates. */
function ignoredByGit(array $paths): array
{
    $result = Process::path(repoPath())->input(implode("\n", $paths)."\n")->run(['git', 'check-ignore', '--no-index', '--stdin']);

    // Exit 0: some paths ignored. Exit 1: none ignored. Anything else: git failed.
    expect($result->exitCode())->toBeIn([0, 1], $result->errorOutput());

    return array_values(array_filter(explode("\n", trim($result->output()))));
}

it('BOOT-REQ-016: never ignores anything under .kiro', function () {
    $files = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(repoPath('.kiro'), FilesystemIterator::SKIP_DOTS)))
        ->map(fn (SplFileInfo $file) => '.kiro/'.ltrim(str_replace(repoPath('.kiro'), '', $file->getPathname()), DIRECTORY_SEPARATOR))
        ->values()
        ->all();

    // Also probe paths that future specs will create, so a broad pattern cannot slip in.
    $probes = [
        '.kiro/hooks/probe.json',
        '.kiro/skills/probe/SKILL.md',
        '.kiro/steering/probe.md',
        '.kiro/specs/probe/tasks.md',
        '.kiro/settings/mcp.json',
        '.kiro/logs/probe.log',
    ];

    expect($files)->not->toBeEmpty()
        ->and(ignoredByGit([...$files, ...$probes]))->toBe([]);
});

it('BOOT-REQ-017: keeps .gitignore and .env.example under version control', function () {
    // A developer's global gitignore can exclude these files; once tracked, git keeps them.
    $result = Process::path(repoPath())->run(['git', 'ls-files', '--', '.gitignore', '.env.example']);

    expect($result->successful())->toBeTrue($result->errorOutput())
        ->and(array_filter(explode("\n", trim($result->output()))))->toEqualCanonicalizing(['.gitignore', '.env.example']);
});

it('BOOT-REQ-017: ignores .env and keeps secrets out of .env.example', function () {
    expect(ignoredByGit(['.env']))->toBe(['.env']);

    expect(repoFile('.env.example'))
        ->toMatch('/^APP_KEY=$/m')
        ->not->toMatch('/^DB_PASSWORD=.+$/m')
        ->not->toMatch('/^(AWS_SECRET_ACCESS_KEY|MAIL_PASSWORD|REDIS_PASSWORD)=(?!null$).+$/m');
});
