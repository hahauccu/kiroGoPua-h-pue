<?php

namespace App\Providers;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Random\RandomSource;
use App\Domain\Random\SecureRandomSource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // RNG-REQ-002: every environment uses the CSPRNG. Tests inject a seeded engine explicitly.
        $this->app->singleton(RandomSource::class, SecureRandomSource::class);

        // Poem sets are read once per request.
        $this->app->singleton(PoemCatalog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
