<?php

use App\Http\Middleware\AddAppVersion;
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
        // The Vue app logs in with the session cookie (Sanctum SPA authentication).
        $middleware->statefulApi();
        $middleware->api(prepend: [AddAppVersion::class]);
        // The login form is part of the Vue app on the home page.
        $middleware->redirectGuestsTo('/');

        // Customers answer through a secret personal link without a session to protect, and may
        // leave the page open for hours; an expired token must not lose their answer.
        $middleware->preventRequestForgery(except: ['auftrag/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
