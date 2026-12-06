<?php

use App\Exceptions\GenerationException;
use App\Http\Middleware\AuthenticateAsSingleUser;
use App\Http\Middleware\AuthenticateWithAccessKey;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Auto-login must run after the session starts and *before* the auth
        // middleware (Laravel otherwise sorts `auth` ahead of this append).
        // If a request somehow has no user, send it home — never to a removed /login route.
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            AuthenticateAsSingleUser::class,
        );
        $middleware->prependToPriorityList(
            AuthenticateAsSingleUser::class,
            RequireAccessKey::class,
        );

        $middleware->redirectGuestsTo(function (Request $request) {
            return $request->is('oauth/authorize') ? $request->fullUrl() : '/';
        });

        // Rate limit first so wrong keys are throttled too, then the bearer key.
        $middleware->api(prepend: ['throttle:120,1,api', AuthenticateWithAccessKey::class]);

        $middleware->web(append: [
            RequireAccessKey::class,
            AuthenticateAsSingleUser::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // The web pages catch generation failures themselves; the API answers with a 422 like any validation error.
        $exceptions->render(fn (GenerationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $e->getMessage(), 'errors' => ['generation' => [$e->getMessage()]]], 422)
            : null);
    })->create();
