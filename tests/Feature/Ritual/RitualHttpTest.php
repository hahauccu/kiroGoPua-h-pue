<?php

// Spec: .kiro/specs/ritual-http/requirements.md

use App\Domain\Poems\PoemNotAvailable;
use App\Domain\Random\RandomSource;
use App\Domain\Ritual\InvalidRitualAction;
use App\Domain\Ritual\RitualPhase;
use App\Http\Controllers\RitualController;
use App\Support\RitualSession;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\Support\Property;
use Tests\Support\RecordingRandomSource;
use Tests\Support\SeededRandomSource;

beforeEach(fn () => cache()->store()->flush());

/** Bind a random source that replays stick numbers and block rolls in call order. */
function replay(array $script): void
{
    app()->instance(RandomSource::class, new RecordingRandomSource(script: $script));
}

it('HTTP-REQ-001, HTTP-REQ-003: shows the idle state with the documented fields', function () {
    $this->getJson('/ritual')
        ->assertOk()
        ->assertExactJson([
            'phase' => 'idle', 'draws' => 0, 'draws_left' => 0, 'max_draws' => 3,
            'can_draw' => false, 'can_throw' => false, 'stick' => null, 'throw' => null, 'revealable' => false,
        ]);
});

it('HTTP-REQ-002, HTTP-REQ-003: runs a whole round through the endpoints and keeps it in the session', function () {
    replay([27, 10, 10, 5, 250, 10]); // stick 27, laughing; stick 5, divine yes

    $this->postJson('/ritual/start')->assertOk()->assertJson(['phase' => 'meditating', 'can_draw' => true, 'draws_left' => 3]);
    $this->postJson('/ritual/draw')->assertOk()->assertJson([
        'phase' => 'awaiting_throw', 'draws' => 1, 'can_throw' => true,
        'stick' => ['number' => 27, 'ganzhi' => '戊辰', 'label' => '第二十七首'],
    ]);
    $this->postJson('/ritual/throw')->assertOk()->assertJson([
        'phase' => 'failed', 'draws_left' => 2, 'revealable' => false,
        'throw' => ['left' => 'flat', 'right' => 'flat', 'outcome' => 'xiao'],
    ]);
    $this->postJson('/ritual/draw')->assertOk()->assertJson(['stick' => ['number' => 5], 'draws' => 2]);
    $this->postJson('/ritual/throw')->assertOk()->assertJson(['phase' => 'confirmed', 'revealable' => true, 'throw' => ['outcome' => 'sheng']]);

    $this->getJson('/ritual')->assertJson(['phase' => 'confirmed', 'stick' => ['number' => 5]]);
    expect(session(RitualSession::KEY)['phase'])->toBe('confirmed');

    $this->postJson('/ritual/leave')->assertOk()->assertJson(['phase' => 'idle']);
});

it('HTTP-REQ-004: never sends poem content', function () {
    replay([1, 10, 250]);
    $this->postJson('/ritual/start');
    $this->postJson('/ritual/draw');
    $json = $this->postJson('/ritual/throw')->assertJson(['revealable' => true])->getContent();

    expect($json)->not->toContain('日出便見')->not->toContain('lines')->not->toContain('explanation')->not->toContain('grade');
});

it('HTTP-REQ-005: data sent by the client never changes the outcome', function () {
    $fields = ['stick', 'outcome', 'seed', 'left', 'right', 'phase', 'draws', 'number', 'result', 'face'];
    $values = [1, 60, 'sheng', 'li', 'confirmed', 'standing', 3, 0, -1, true, ['number' => 1]];

    Property::forAll(
        function (SeededRandomSource $rng) use ($fields, $values) {
            $actions = [];
            for ($i = 0, $n = $rng->int(1, 12); $i < $n; $i++) {
                $actions[] = ['start', 'draw', 'draw', 'throw', 'throw', 'throw', 'leave'][$rng->int(0, 6)];
            }
            $forged = [];
            foreach ($fields as $field) {
                if ($rng->int(0, 1) === 1) {
                    $forged[$field] = $values[$rng->int(0, count($values) - 1)];
                }
            }

            return [['start', ...$actions], $forged, $rng->int(0, PHP_INT_MAX)];
        },
        function (array $actions, array $forged, int $seed) {
            $run = function (bool $withForgery) use ($actions, $forged, $seed): array {
                app()->instance(RandomSource::class, new SeededRandomSource($seed));
                // Routes cache their controller instance; drop it so each run gets the fresh source.
                foreach (Route::getRoutes()->getRoutes() as $route) {
                    $route->flushController();
                }
                session()->flush();
                cache()->store()->flush();
                $responses = [];

                foreach ($actions as $action) {
                    $uri = '/ritual/'.$action.($withForgery ? '?'.http_build_query($forged) : '');
                    $headers = $withForgery ? ['X-Stick' => '1', 'X-Outcome' => 'sheng', 'X-Seed' => '42'] : [];
                    $response = $this->postJson($uri, $withForgery ? $forged : [], $headers);
                    $responses[] = [$response->status(), $response->json()];
                }

                return [$responses, session(RitualSession::KEY)];
            };

            return $run(false) === $run(true);
        },
        runs: 60,
    );
});

it('HTTP-REQ-006: the controller never reads the request', function () {
    $source = file_get_contents(repoPath('app/Http/Controllers/RitualController.php'));

    expect($source)->not->toContain('Request')
        ->not->toContain('request(')
        ->not->toContain('->input(')
        ->not->toContain('$_POST')
        ->not->toContain('$_GET');
});

arch('HTTP-REQ-006: RitualController does not depend on the HTTP request')
    ->expect(RitualController::class)
    ->not->toUse([Request::class, 'request']);

it('HTTP-REQ-007: a disallowed action returns 409 with the unchanged state', function () {
    $this->postJson('/ritual/start');

    $this->postJson('/ritual/throw')
        ->assertStatus(409)
        ->assertJsonPath('state.phase', 'meditating')
        ->assertJsonStructure(['error', 'state' => ['phase', 'draws', 'can_draw']]);

    $this->postJson('/ritual/leave');
    $this->postJson('/ritual/draw')->assertStatus(409)->assertJsonPath('state.phase', 'idle');
});

it('HTTP-REQ-007: a disallowed action is an expected answer and is not written to the error log', function () {
    $handler = app(ExceptionHandler::class);

    expect($handler->shouldReport(InvalidRitualAction::for('throw', RitualPhase::Idle)))->toBeFalse()
        ->and($handler->shouldReport(PoemNotAvailable::number(7)))->toBeFalse()
        ->and($handler->shouldReport(new RuntimeException('a real fault')))->toBeTrue();
});

it('HTTP-REQ-008: POST routes are in the web group, which checks CSRF tokens', function () {
    $groups = app(Kernel::class)->getMiddlewareGroups();

    expect($groups['web'])->toContain(ValidateCsrfToken::class);
    foreach (['start', 'draw', 'throw', 'leave'] as $name) {
        expect(Route::getRoutes()->getByName("ritual.{$name}")->gatherMiddleware())->toContain('web');
    }
});

it('HTTP-REQ-008: the CSRF middleware rejects a POST without a token and accepts one with it', function () {
    // CSRF is switched off while tests run (Laravel docs), so exercise the middleware directly.
    $middleware = new class(app(), app('encrypter')) extends ValidateCsrfToken
    {
        protected function runningUnitTests()
        {
            return false;
        }
    };

    $session = app('session.store');
    $session->start();
    $request = Request::create('/ritual/draw', 'POST');
    $request->setLaravelSession($session);

    expect(fn () => $middleware->handle($request, fn () => response('ok')))->toThrow(TokenMismatchException::class);

    $request->headers->set('X-CSRF-TOKEN', $session->token());
    expect($middleware->handle($request, fn () => response('ok'))->getContent())->toBe('ok');
});

it('HTTP-REQ-009: limits each IP to 30 requests a minute', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->getJson('/ritual')->assertOk();
    }

    $this->getJson('/ritual')->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->getJson('/ritual')->assertOk();
});

it('HTTP-REQ-010: every ritual route is named', function () {
    foreach (['show' => 'GET', 'start' => 'POST', 'draw' => 'POST', 'throw' => 'POST', 'leave' => 'POST'] as $name => $method) {
        $route = Route::getRoutes()->getByName("ritual.{$name}");
        expect($route)->not->toBeNull()->and($route->methods())->toContain($method);
    }
});
