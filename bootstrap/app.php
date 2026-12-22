<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel's default guest redirect is route('login') (set by ApplicationBuilder before this
        // callback runs). This API has no login page, so /api/* guests get no redirect target:
        // the AuthenticationException is then rendered as 401 JSON by the exception handler
        // (shouldRenderJsonWhen below). All other routes keep the default route('login') redirect.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* error is JSON (401, 404, 405, 422, 429, 500), even when the
        // client does not send "Accept: application/json". With APP_DEBUG=false a
        // 500 returns only {"message": "Server Error"}.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
