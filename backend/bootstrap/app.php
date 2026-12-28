<?php

use App\Http\Middleware\EnsureAppVersion;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureStaffActive;
use App\Http\Middleware\EnsureTwoFactorSetUp;
use App\Http\Middleware\ForcePasswordChange;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::middleware('web')->group(base_path('routes/admin.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.app-version' => EnsureAppVersion::class,
            'api.password-changed' => EnsurePasswordChanged::class,
            'active' => EnsureStaffActive::class,             // admin (Step 18)
            'password.fresh' => ForcePasswordChange::class,
            '2fa' => EnsureTwoFactorSetUp::class,
        ]);

        // Signed-in staff opening the sign-in / reset pages go to the dashboard
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        // API guests get a JSON 401, never a redirect (even without Accept: application/json).
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->getHost() === config('app.api_domain') ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->getHost() === config('app.api_domain') || $request->expectsJson(),
        );

        // App: a token we revoked → say why (app "Signed out" screen, 2026-12-27)
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->getHost() === config('app.api_domain')) {
                $reason = \App\Models\Employee::signOutReason($request->bearerToken());

                return response()->json(['message' => 'Unauthenticated.'] + ($reason ? ['code' => 'signed_out', 'reason' => $reason] : []), 401);
            }
        });

        // Admin: "no access" card from the demo (403) inside the panel shell
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 403 && $request->getHost() === config('app.admin_domain')
                && $request->user() && ! $request->expectsJson()) {
                return response()->view('admin.errors.403', [], 403);
            }
        });
    })->create();
