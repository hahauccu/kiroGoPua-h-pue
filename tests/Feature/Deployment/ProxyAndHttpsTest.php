<?php

// Spec: .kiro/specs/deployment/requirements.md

use App\Domain\Random\RandomSource;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

uses(RefreshDatabase::class);

// A test-only address standing in for the reverse proxy that connects to PHP.
const DEPL_PROXY_ADDR = '10.20.30.40';

beforeEach(function () {
    cache()->store()->flush();
    $this->withServerVariables(['REMOTE_ADDR' => DEPL_PROXY_ADDR]);
});

function deplIpv4(SeededRandomSource $rng): string
{
    return implode('.', [$rng->int(1, 223), $rng->int(0, 255), $rng->int(0, 255), $rng->int(1, 254)]);
}

/** Random X-Forwarded-For values: IPv4, IPv6, chains and garbage. */
function deplForgedXff(SeededRandomSource $rng): string
{
    return match ($rng->int(0, 3)) {
        0 => deplIpv4($rng),
        1 => sprintf('2001:db8::%x:%x', $rng->int(0, 0xFFFF), $rng->int(0, 0xFFFF)),
        2 => deplIpv4($rng).', '.deplIpv4($rng),
        default => str_repeat(chr($rng->int(97, 122)), $rng->int(1, 20)),
    };
}

/** Evaluate config/trustedproxy.php with TRUSTED_PROXIES set to $value (null = unset). */
function deplShippedProxies(?string $value): mixed
{
    $saved = [getenv('TRUSTED_PROXIES'), $_ENV['TRUSTED_PROXIES'] ?? null, $_SERVER['TRUSTED_PROXIES'] ?? null];
    $set = function (string|false|null $v, ?string $env, ?string $server) {
        $v === false || $v === null ? putenv('TRUSTED_PROXIES') : putenv('TRUSTED_PROXIES='.$v);
        if ($env === null) {
            unset($_ENV['TRUSTED_PROXIES']);
        } else {
            $_ENV['TRUSTED_PROXIES'] = $env;
        }
        if ($server === null) {
            unset($_SERVER['TRUSTED_PROXIES']);
        } else {
            $_SERVER['TRUSTED_PROXIES'] = $server;
        }
    };

    $set($value, $value, $value);
    try {
        return (require config_path('trustedproxy.php'))['proxies'];
    } finally {
        $set(...$saved);
    }
}

it('DEPL-REQ-012: the shipped default trusts no proxy unless TRUSTED_PROXIES names one', function () {
    expect(deplShippedProxies(null))->toBeNull()
        ->and(deplShippedProxies(''))->toBeNull()
        ->and(deplShippedProxies('10.0.0.1,10.0.0.0/8'))->toBe('10.0.0.1,10.0.0.0/8');
});

it('DEPL-REQ-012: without TRUSTED_PROXIES a forged X-Forwarded-For never changes the rate limit key', function () {
    // The value config/trustedproxy.php ships with when TRUSTED_PROXIES is unset.
    config(['trustedproxy.proxies' => deplShippedProxies(null)]);

    Property::forAll(
        function (SeededRandomSource $rng) {
            $headers = [];
            for ($i = 0; $i < 31; $i++) {
                $headers[] = deplForgedXff($rng);
            }

            return [$headers];
        },
        function (array $headers) {
            cache()->store()->flush();
            foreach (array_slice($headers, 0, 30) as $i => $xff) {
                $this->getJson('/ritual', ['X-Forwarded-For' => $xff])->assertOk();
            }
            $this->getJson('/ritual', ['X-Forwarded-For' => $headers[30]])->assertStatus(429);
        },
        runs: 10,
    );
});

it('DEPL-REQ-012: with the proxy in TRUSTED_PROXIES each visitor address is counted separately', function () {
    config(['trustedproxy.proxies' => DEPL_PROXY_ADDR]);

    Property::forAll(
        function (SeededRandomSource $rng) {
            $visitors = [];
            while (count($visitors) < 32) {
                $visitors[deplIpv4($rng)] = true;
            }

            return [array_keys($visitors)];
        },
        function (array $visitors) {
            cache()->store()->flush();
            $repeat = array_pop($visitors);
            // 31 different visitors behind the same proxy: none is limited.
            foreach ($visitors as $visitor) {
                $this->getJson('/ritual', ['X-Forwarded-For' => $visitor])->assertOk();
            }
            // One visitor alone still gets 30 per minute.
            for ($i = 0; $i < 30; $i++) {
                $this->getJson('/ritual', ['X-Forwarded-For' => $repeat])->assertOk();
            }
            $this->getJson('/ritual', ['X-Forwarded-For' => $repeat])->assertStatus(429);
        },
        runs: 10,
    );
});

/** Fake build manifest so Vite URLs exist without running npm run build. */
function deplFakeManifest(): void
{
    $public = tempDir();
    mkdir($public.'/build');
    file_put_contents($public.'/build/manifest.json', json_encode([
        'resources/css/app.css' => ['file' => 'assets/app-test.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
        'resources/js/app.js' => ['file' => 'assets/app-test.js', 'src' => 'resources/js/app.js', 'isEntry' => true],
    ]));
    app()->usePublicPath($public);
}

/** Share a confirmed round and return the link the server generated. */
function deplShareUrl(): string
{
    app()->instance(RandomSource::class, new RecordingRandomSource(script: [5, 10, 250]));
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $route->flushController();
    }
    test()->postJson('/ritual/start')->assertOk();
    test()->postJson('/ritual/draw')->assertOk();
    test()->postJson('/ritual/throw')->assertJson(['phase' => 'confirmed']);

    return (string) test()->postJson('/ritual/share', ['name' => 'Mei'])->assertCreated()->json('url');
}

it('DEPL-REQ-013: an https APP_URL makes share links and Vite assets https', function () {
    deplFakeManifest();
    config(['app.url' => 'https://example.com']);
    (new AppServiceProvider(app()))->boot();

    $url = deplShareUrl();

    expect($url)->toStartWith('https://')
        ->and(route('readings.show', ['reading' => '01ARZ3NDEKTSV4RRFFQ69G5FAV']))->toStartWith('https://')
        ->and(Vite::asset('resources/js/app.js'))->toStartWith('https://')->toEndWith('/build/assets/app-test.js');

    // The page itself is requested over plain http (as behind a TLS-terminating proxy) and still links https assets.
    $this->get($url)->assertOk()->assertSee('https://localhost/build/assets/app-test.js', false);
});

it('DEPL-REQ-013: an http APP_URL keeps the request scheme', function () {
    deplFakeManifest();
    config(['app.url' => 'http://localhost']);
    (new AppServiceProvider(app()))->boot();

    $url = deplShareUrl();

    expect($url)->toStartWith('http://')
        ->and(Vite::asset('resources/js/app.js'))->toStartWith('http://');

    $this->get($url)->assertOk()->assertSee('http://localhost/build/assets/app-test.js', false);
});
