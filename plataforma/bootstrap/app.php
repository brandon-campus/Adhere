<?php

use App\Http\Middleware\AsegurarProfesionalActivo;
use App\Http\Middleware\ExigirCambioPassword;
use App\Http\Middleware\ExigirCambioPin;
use App\Http\Middleware\ExigirPoliticaVigente;
use App\Http\Middleware\ReconocerDispositivoPaciente;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
            'paciente.dispositivo' => ReconocerDispositivoPaciente::class,
            'pin.cambiado' => ExigirCambioPin::class,
            'politica.aceptada' => ExigirPoliticaVigente::class,
        ]);

        // Debe reconocer el dispositivo antes de que `auth:paciente` decida (Laravel ordena los middleware por prioridad).
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ReconocerDispositivoPaciente::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('paciente', 'paciente/*')
            ? route('paciente.bienvenida')
            : route('clinico.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('paciente', 'paciente/*')
            ? route('paciente.inicio')
            : route('clinico.pacientes.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
