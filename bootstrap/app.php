<?php

use App\Http\Middleware\FansOpen;
use App\Http\Middleware\JwtAuthMiddleware;
use App\Http\Middleware\RequireFanProfile;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [SetLocale::class]);
        // Both only answer signed links: mail programs may call the first by
        // themselves, and the server keeps no session for the second
        $middleware->validateCsrfTokens(except: ['waitlist/*/leave', 'moderation']);
        $middleware->alias([
            'auth.jwt' => JwtAuthMiddleware::class,
            'fans.open' => FansOpen::class,
            'fan' => RequireFanProfile::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
