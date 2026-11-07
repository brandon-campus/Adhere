<?php

use App\Http\Middleware\AsegurarProfesionalActivo;
use App\Http\Middleware\ExigirCambioPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'profesional.activo' => AsegurarProfesionalActivo::class,
            'password.cambiada' => ExigirCambioPassword::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('clinico.login'));
        $middleware->redirectUsersTo(fn () => route('clinico.pacientes.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
