<?php

use App\Http\Middleware\EnsureUserIsAdministrador;
use App\Http\Middleware\EnsureUserIsResponsavel;
use App\Http\Middleware\EnsureUserIsServidor;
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
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'servidor' => EnsureUserIsServidor::class,
            'administrador' => EnsureUserIsAdministrador::class,
            'responsavel' => EnsureUserIsResponsavel::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
