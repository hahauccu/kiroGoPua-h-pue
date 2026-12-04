<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md

it('BOOT-REQ-004: uses Pest 4 with the Laravel plugin', function () {
    $dev = repoJson('composer.json')['require-dev'];

    expect($dev)->toHaveKeys(['pestphp/pest', 'pestphp/pest-plugin-laravel'])
        ->not->toHaveKey('phpunit/phpunit')
        ->and($dev['pestphp/pest'])->toStartWith('^4.');
});

it('BOOT-REQ-007/008: exposes lint and analyse composer scripts with Larastan level 6', function () {
    $composer = repoJson('composer.json');

    expect($composer['require-dev'])->toHaveKey('larastan/larastan')
        ->and($composer['scripts']['lint'])->toBe(['pint --test'])
        ->and($composer['scripts']['analyse'][0])->toStartWith('phpstan analyse');

    expect(repoFile('phpstan.neon'))
        ->toMatch('/^\s+level: 6$/m')
        ->toContain('- app/');
});

it('BOOT-REQ-009: keeps Vite and Tailwind CSS', function () {
    $dev = repoJson('package.json')['devDependencies'];

    expect($dev)->toHaveKeys(['vite', 'tailwindcss', '@tailwindcss/vite', 'laravel-vite-plugin'])
        ->and(repoJson('package.json')['scripts']['build'])->toBe('vite build');
});

it('BOOT-REQ-010: Alpine.js and three.js arrive only with the scene-foundation spec', function () {
    // Bootstrap left them out on purpose; scene-foundation (SCENE-REQ-001) is the spec that adds them.
    $package = repoJson('package.json');
    $all = array_merge($package['dependencies'] ?? [], $package['devDependencies'] ?? []);
    $added = array_intersect(['alpinejs', 'three'], array_keys($all));

    if ($added !== []) {
        expect(repoFile('.kiro/specs/scene-foundation/requirements.md'))->toContain('SCENE-REQ-001')->toContain('alpinejs');
    } else {
        expect($added)->toBe([]);
    }
});

it('BOOT-REQ-013: installs Laravel Boost as a dev dependency', function () {
    $composer = repoJson('composer.json');

    expect($composer['require-dev'])->toHaveKey('laravel/boost')
        ->and($composer['require'])->not->toHaveKey('laravel/boost');
});
