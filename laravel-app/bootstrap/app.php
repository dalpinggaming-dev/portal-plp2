<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
        ]);
        // Endpoint sinkronisasi Google Form dilindungi token, bukan CSRF.
        $middleware->validateCsrfTokens(except: ['api/pendaftaran']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->isAdmin()
            ? route('admin.dashboard') : route('peserta.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
