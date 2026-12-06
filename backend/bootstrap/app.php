<?php

use App\Http\Middleware\EnsureAppVersion;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.app-version' => EnsureAppVersion::class,
            'api.password-changed' => EnsurePasswordChanged::class,
        ]);

        // API guests get a JSON 401, never a redirect (even without Accept: application/json).
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->getHost() === config('app.api_domain') ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->getHost() === config('app.api_domain') || $request->expectsJson(),
        );
    })->create();
