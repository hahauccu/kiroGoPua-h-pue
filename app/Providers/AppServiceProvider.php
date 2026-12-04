<?php

namespace App\Providers;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Random\RandomSource;
use App\Domain\Random\SecureRandomSource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // HTTP-REQ-009: one round needs about ten requests; 30 per minute per IP leaves room.
        RateLimiter::for('ritual', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // DEPL-REQ-013: behind a TLS-terminating proxy the request may arrive as http; trust APP_URL.
        URL::forceHttps(str_starts_with((string) config('app.url'), 'https://'));
    }
}
