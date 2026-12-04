<?php

use App\Domain\Ritual\InvalidRitualAction;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // HTTP-REQ-007: an action the phase does not allow is a conflict; send the current state back.
        $exceptions->render(fn (InvalidRitualAction $e) => response()->json([
            'error' => $e->getMessage(),
            'state' => new RitualStateResource(app(RitualSession::class)->get()),
        ], 409));
    })->create();
