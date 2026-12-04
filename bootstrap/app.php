<?php

use App\Domain\Poems\PoemNotAvailable;
use App\Domain\Ritual\InvalidRitualAction;
use App\Http\Middleware\SetLocale;
use App\Http\Resources\RitualStateResource;
use App\Support\RitualSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // I18N-REQ-001, I18N-REQ-004: appended after EncryptCookies, so it reads the decrypted cookie.
        $middleware->appendToGroup('web', [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Both are expected answers (409 / 404), not faults; logging each one filled the log with stack traces.
        $exceptions->dontReport([InvalidRitualAction::class, PoemNotAvailable::class]);

        // HTTP-REQ-007: an action the phase does not allow is a conflict; send the current state back.
        $exceptions->render(fn (InvalidRitualAction $e) => response()->json([
            'error' => $e->getMessage(),
            'state' => new RitualStateResource(app(RitualSession::class)->get()),
        ], 409));

        // REVL-REQ-006: the confirmed stick's poem is not published; say so without any content.
        $exceptions->render(fn (PoemNotAvailable $e) => response()->json(['error' => $e->getMessage()], 404));
    })->create();
