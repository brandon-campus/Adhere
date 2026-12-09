<?php

namespace App\Http\Controllers\Clinico;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\InvitacionesProfesional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\View\View;

/**
 * Enlace de invitación (un solo uso, 72 h): el profesional crea su contraseña y ya no tiene que cambiarla al entrar.
 */
class InvitacionController extends Controller
{
    public function show(Request $request, string $token, InvitacionesProfesional $invitaciones): View
    {
        $usuario = $this->usuario((string) $request->query('email'));
        $valido = $usuario !== null && $invitaciones->broker()->tokenExists($usuario, $token);

        return view('clinico.auth.invitacion', [
            'token' => $token,
            'email' => $usuario?->email,
            'valido' => $valido,
        ]);
    }

    public function store(Request $request, InvitacionesProfesional $invitaciones): RedirectResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaPassword::min(12)->letters()->numbers()],
        ]);

        if ($this->usuario($datos['email']) === null) {
            return back()->withErrors(['password' => __('El enlace no es válido o ha caducado. Pide una invitación nueva al administrador.')]);
        }

        $estado = $invitaciones->broker()->reset(
            [...$datos, 'password_confirmation' => $request->input('password_confirmation')],
            function (User $usuario, string $password): void {
                $usuario->forceFill(['password' => $password, 'debe_cambiar_password' => false])->save();
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->withErrors(['password' => __('El enlace no es válido o ha caducado. Pide una invitación nueva al administrador.')]);
        }

        return redirect()->route('clinico.login')->with('estado', __('Contraseña creada. Ya puedes entrar con tu correo y tu contraseña.'));
    }

    /**
     * Profesional que puede aceptar la invitación (existe, no está de baja ni bloqueado).
     */
    private function usuario(string $email): ?User
    {
        $usuario = User::query()->where('email', $email)->first();

        return $usuario !== null && ! $usuario->estaBloqueado() ? $usuario : null;
    }
}
