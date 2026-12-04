<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md

function ciWorkflow(): string
{
    return repoFile('.github/workflows/ci.yml');
}

it('BOOT-REQ-020: runs lint, analyse, test and build in order on push and pull request', function () {
    $ci = ciWorkflow();

    expect($ci)->toMatch('/^on:$/m')
        ->toMatch('/^\s+push:/m')
        ->toMatch('/^\s+pull_request:/m');

    $positions = array_map(
        fn (string $command) => strpos($ci, $command),
        ['composer lint', 'composer analyse', 'composer test', 'npm run build'],
    );

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('BOOT-REQ-021: has no deploy step and needs no repository secrets', function () {
    expect(ciWorkflow())
        ->not->toContain('secrets.')
        ->not->toMatch('/deploy/i');
});
