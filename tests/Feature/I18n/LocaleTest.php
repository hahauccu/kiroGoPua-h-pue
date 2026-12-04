<?php

// Spec: .kiro/specs/i18n/requirements.md

use App\Domain\Poems\PoemCatalog;
use App\Domain\Random\RandomSource;
use App\Http\Middleware\SetLocale;
use App\Models\Reading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

uses(RefreshDatabase::class);

beforeEach(function () {
    cache()->store()->flush();
    $this->withoutVite();
});

/** The value of <html lang="…"> in a page. */
function htmlLang(TestResponse $response): string
{
    preg_match('/<html lang="([^"]*)">/', (string) $response->getContent(), $m);

    return $m[1] ?? '';
}

/** @return array<string, mixed> the decoded #ui-strings payload */
function uiStrings(TestResponse $response): array
{
    preg_match('#<script type="application/json" id="ui-strings">(.*?)</script>#s', (string) $response->getContent(), $m);

    return json_decode($m[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);
}

function sharedReading(): Reading
{
    return Reading::create([
        'set' => 'liushi-jiazi',
        'stick_number' => 1,
        'name' => 'Mei',
        'confirmed_at' => Carbon::parse('2026-12-04 08:30:00'),
    ]);
}

it('I18N-REQ-001: English by default, whatever the browser asks for', function () {
    $response = $this->get('/', ['Accept-Language' => 'zh-TW,zh;q=0.9'])->assertOk();

    expect(htmlLang($response))->toBe('en');
    $response->assertSee('Oracle Sticks')->assertSee('Hold a question in your heart')->assertDontSee('求籤');
});

it('I18N-REQ-002: a JSON request switches to zh_TW and later pages are in Chinese', function () {
    $response = $this->postJson('/locale', ['locale' => 'zh_TW'])
        ->assertOk()
        ->assertExactJson(['locale' => 'zh_TW'])
        ->assertCookie(SetLocale::COOKIE, 'zh_TW');

    $expires = $response->getCookie(SetLocale::COOKIE)->getExpiresTime();
    expect($expires - time())->toBeGreaterThan(364 * 86400)->toBeLessThanOrEqual(366 * 86400);

    $page = $this->withCookie(SetLocale::COOKIE, 'zh_TW')->get('/')->assertOk();
    expect(htmlLang($page))->toBe('zh-TW');
    $page->assertSee('求籤')->assertSee('台灣廟宇三千年的隨機數產生器');

    $back = $this->withCookie(SetLocale::COOKIE, 'en')->get('/');
    expect(htmlLang($back))->toBe('en');
});

it('I18N-REQ-002: a form request redirects back to the page it came from', function () {
    $reading = sharedReading();
    $from = route('readings.show', $reading);

    $this->from($from)->post('/locale', ['locale' => 'zh_TW'])
        ->assertRedirect($from)
        ->assertCookie(SetLocale::COOKIE, 'zh_TW');
});

it('I18N-REQ-003: an unsupported locale is refused and no cookie is set', function (mixed $locale) {
    $this->postJson('/locale', ['locale' => $locale])
        ->assertStatus(422)
        ->assertJsonValidationErrors('locale')
        ->assertCookieMissing(SetLocale::COOKIE);
})->with([
    'hyphen' => ['zh-TW'],
    'upper case' => ['ZH_TW'],
    'other language' => ['fr'],
    'empty' => [''],
    'path' => ['../en'],
    'array' => [['zh_TW']],
    'number' => [1],
]);

it('I18N-REQ-004: any cookie value ends in a supported language, and only an exact match switches it', function () {
    $tricky = ['zh_TW', 'en', 'ZH_TW', 'Zh_tw', 'EN', 'zh-TW', 'zh', 'zh_TW ', ' zh_TW', "zh_TW\0", '../en', 'en/../zh_TW', 'fr', '', '0', 'null', 'zh_CN'];

    Property::forAll(
        function (SeededRandomSource $rng) use ($tricky) {
            if ($rng->int(0, 2) > 0) {
                $value = $tricky[$rng->int(0, count($tricky) - 1)];
            } else {
                $value = '';
                for ($i = 0, $n = $rng->int(0, 40); $i < $n; $i++) {
                    $value .= chr($rng->int(32, 126));
                }
            }

            // Encrypted is what Laravel itself would have set; raw is a hand-made or tampered cookie.
            return [$value, $rng->int(0, 1) === 1];
        },
        function (string $value, bool $encrypted) {
            // Start each case without the cookies set by earlier cases (the closure runs bound to the test case).
            $this->defaultCookies = [];
            $this->unencryptedCookies = [];
            $request = $encrypted ? $this->withCookie(SetLocale::COOKIE, $value) : $this->withUnencryptedCookie(SetLocale::COOKIE, $value);
            $lang = htmlLang($request->get('/')->assertOk());
            $chinese = $encrypted && $value === 'zh_TW';

            return in_array($lang, ['en', 'zh-TW'], true)
                && ($lang === 'zh-TW') === $chinese
                && in_array(SetLocale::resolve($value), config('app.supported_locales'), true);
        },
        runs: 150,
    );

    foreach ([null, 0, 1.5, true, ['zh_TW'], new stdClass] as $odd) {
        expect(SetLocale::resolve($odd))->toBe('en');
    }
});

it('I18N-REQ-008: the ritual JSON is the same in English and Chinese', function () {
    $actions = ['start', 'draw', 'throw', 'throw', 'fortune', 'leave'];

    Property::forAll(
        function (SeededRandomSource $rng) use ($actions) {
            $sequence = ['start'];
            for ($i = 0, $n = $rng->int(1, 14); $i < $n; $i++) {
                $sequence[] = $actions[$rng->int(0, count($actions) - 1)];
            }

            return [$sequence, $rng->int(0, PHP_INT_MAX)];
        },
        function (array $sequence, int $seed) {
            $run = function (string $locale) use ($sequence, $seed): array {
                app()->instance(RandomSource::class, new SeededRandomSource($seed));
                foreach (Route::getRoutes()->getRoutes() as $route) {
                    $route->flushController();
                }
                session()->flush();
                cache()->store()->flush();
                // Browsers send cookies with same-origin fetch; Laravel's JSON test helpers only do with credentials.
                test()->withCredentials()->withCookie(SetLocale::COOKIE, $locale);

                $responses = [];
                foreach ([...$sequence, 'state'] as $action) {
                    $response = match ($action) {
                        'fortune' => test()->getJson('/ritual/fortune'),
                        'state' => test()->getJson('/ritual'),
                        default => test()->postJson('/ritual/'.$action),
                    };
                    $responses[] = [$response->status(), $response->json()];
                }
                // The cookie really took effect, so equality below is not trivially true.
                expect(app()->getLocale())->toBe($locale);

                return $responses;
            };

            return $run('en') === $run('zh_TW');
        },
        runs: 60,
    );
});

it('I18N-REQ-009: pages carry the current language copy as escaped JSON', function () {
    $en = uiStrings($this->get('/'));
    expect($en['locale'])->toBe('en')
        ->and($en['strings'])->toBe(require repoPath('lang/en/ui.php'));

    $zh = uiStrings($this->withCookie(SetLocale::COOKIE, 'zh_TW')->get(route('readings.show', sharedReading())));
    expect($zh['locale'])->toBe('zh_TW')
        ->and($zh['strings'])->toBe(require repoPath('lang/zh_TW/ui.php'));

    // A string that tries to close the <script> element stays inside the JSON.
    $this->withCookie(SetLocale::COOKIE, 'en');
    trans('ui');
    app('translator')->addLines(['ui.share.someone' => '</script><b id="x">'], 'en');
    $page = $this->get('/');
    expect((string) $page->getContent())->not->toContain('</script><b id="x">')
        ->and(uiStrings($page)['strings']['share']['someone'])->toBe('</script><b id="x">');
});

it('I18N-REQ-010: home and share pages use the catalog and offer a no-JS language switch', function () {
    $reading = sharedReading();

    foreach (['/', route('readings.show', $reading)] as $url) {
        $this->withCookie(SetLocale::COOKIE, 'en')->get($url)
            ->assertSee('<form method="POST" action="'.route('locale.update').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="locale" value="en"', false)
            ->assertSee('name="locale" value="zh_TW"', false);
    }

    $this->withCookie(SetLocale::COOKIE, 'zh_TW')->get('/')->assertSee('語言')->assertSee('求籤');
});

it('I18N-REQ-010: the Chinese share page puts 解籤 first and folds English into <details>', function () {
    $poem = app(PoemCatalog::class)->poem(1);
    $reading = sharedReading();
    $url = route('readings.show', $reading);

    $this->withCookie(SetLocale::COOKIE, 'zh_TW')->get($url)
        ->assertOk()
        ->assertSee('Mei 抽到這支籤')
        ->assertSee('<p class="mt-4 text-center text-xl leading-loose tracking-widest" lang="zh-Hant" data-test="lines">', false)
        ->assertSeeInOrder(['日出便見風雲散', '解籤', $poem->explanationZh, '<details', '看英文翻譯', '英文翻譯', $poem->translation[0], '英文解釋'], false)
        ->assertDontSee('Stick No. 1');

    $this->withCookie(SetLocale::COOKIE, 'en')->get($url)
        ->assertOk()
        ->assertSee('Mei drew this stick')
        ->assertSee('lang="zh-Hant" data-test="lines"', false)
        ->assertSeeInOrder(['Stick No. 1', '日出便見風雲散', 'Translation', $poem->translation[0], 'Meaning', '解籤', $poem->explanationZh], false)
        ->assertDontSee('<details', false);
});

it('I18N-REQ-011: /locale is named, in the web group and throttled', function () {
    $route = Route::getRoutes()->getByName('locale.update');

    expect($route->uri())->toBe('locale')
        ->and($route->methods())->toBe(['POST'])
        ->and($route->gatherMiddleware())->toContain('web')->toContain('throttle:ritual');
});
