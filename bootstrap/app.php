<?php

use App\Http\Middleware\EnsureFullLogin;
use App\Http\Middleware\EnsureInternalUser;
use App\Http\Middleware\EnsurePortalUser;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSandboxBridgeAssertion;
use App\Http\Middleware\EnsureSandboxHandoffAccess;
use App\Http\Middleware\EnsureSessionNotExpired;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Gateway\GatewayException;
use App\Support\GatewayErrorHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/auth.php'));

            Route::middleware(['web', 'session.not-expired', 'auth.full', 'internal'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'session.not-expired', 'auth.full', 'portal'])
                ->prefix('portal')
                ->name('portal.')
                ->group(base_path('routes/portal.php'));

            Route::middleware('sandbox.bridge-assertion')
                ->prefix('internal/sso')
                ->name('internal.sso.')
                ->group(base_path('routes/internal.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'security.headers' => SecurityHeaders::class,
            'session.not-expired' => EnsureSessionNotExpired::class,
            'auth.full' => EnsureFullLogin::class,
            'internal' => EnsureInternalUser::class,
            'portal' => EnsurePortalUser::class,
            'role' => EnsureRole::class,
            'sandbox.bridge-assertion' => EnsureSandboxBridgeAssertion::class,
            'sandbox.handoff' => EnsureSandboxHandoffAccess::class,
        ]);

        $middleware->preventRequestForgery(except: ['auth/handoff']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (GatewayException $exception, Request $request) {
            return app(GatewayErrorHandler::class)->render($request, $exception);
        });
    })->create();
