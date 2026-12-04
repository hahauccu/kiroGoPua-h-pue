<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md

it('BOOT-REQ-014: registers the laravel-boost MCP server for Kiro', function () {
    expect(file_exists(repoPath('.kiro/settings/mcp.json')))->toBeTrue('.kiro/settings/mcp.json is missing');

    $server = repoJson('.kiro/settings/mcp.json')['mcpServers']['laravel-boost'] ?? null;

    expect($server)->not->toBeNull()
        ->and($server['command'])->toBe('php')
        ->and($server['args'])->toBe(['artisan', 'boost:mcp']);
});

it('BOOT-REQ-015: does not generate guideline files for other agents', function (string $file) {
    expect(file_exists(repoPath($file)))->toBeFalse("{$file} should not exist");
})->with(['AGENTS.md', 'CLAUDE.md', '.mcp.json', 'boost.json', '.cursor', '.junie']);
