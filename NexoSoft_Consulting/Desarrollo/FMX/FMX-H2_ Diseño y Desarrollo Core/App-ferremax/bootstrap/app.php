<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureSedeActiva;
use App\Http\Middleware\RoleMiddleware;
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
        // Alias disponible como middleware('role:admin') en rutas
        $middleware->alias([
            'active' => EnsureActiveUser::class,
            'role' => RoleMiddleware::class,
            // SC-002: siempre después de 'active'
            'sede' => EnsureSedeActiva::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
