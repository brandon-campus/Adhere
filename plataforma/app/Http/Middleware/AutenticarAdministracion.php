<?php

namespace App\Http\Middleware;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Autenticación de la administración (Filament). Un profesional con sesión abierta
 * que entra en /admin va a su panel clínico con un aviso, en lugar de ver un 403.
 */
class AutenticarAdministracion extends Authenticate
{
    /**
     * @param  array<string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $usuario = Filament::auth()->user();

        if ($usuario instanceof User && ! $usuario->esSuperadmin() && ! $usuario->estaBloqueado()) {
            throw new HttpResponseException(
                redirect()->route('clinico.pacientes.index')
                    ->with('estado', __('La administración es solo para el superadministrador. Has iniciado sesión como :nombre.', ['nombre' => $usuario->name])),
            );
        }

        parent::authenticate($request, $guards);
    }
}
