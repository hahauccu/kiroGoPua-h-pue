<?php

// Spec: .kiro/specs/rng-engine/requirements.md

use App\Domain\Random\RandomSource;
use App\Domain\Random\SecureRandomSource;
use App\Providers\AppServiceProvider;
use Random\Engine\Secure;

it('RNG-REQ-002: resolves RandomSource to a singleton SecureRandomSource backed by Random\Engine\Secure', function () {
    $source = app(RandomSource::class);

    expect($source)->toBeInstanceOf(SecureRandomSource::class)
        ->and(app(RandomSource::class))->toBe($source);

    $randomizer = (new ReflectionProperty(SecureRandomSource::class, 'randomizer'))->getValue($source);

    expect($randomizer->engine)->toBeInstanceOf(Secure::class);
});

it('RNG-REQ-002: uses the CSPRNG in every environment', function (string $env) {
    app()->detectEnvironment(fn () => $env);
    app()->forgetInstance(RandomSource::class);
    (new AppServiceProvider(app()))->register();

    expect(app(RandomSource::class))->toBeInstanceOf(SecureRandomSource::class);
})->with(['local', 'testing', 'production']);
