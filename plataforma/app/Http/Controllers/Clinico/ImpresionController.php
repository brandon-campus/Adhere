<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Hojas para imprimir y entregar en mano, sin datos de salud:
 * - Credenciales de un profesional (solo superadministrador, justo después de generar la contraseña temporal).
 * - Código de registro de un paciente pendiente (su profesional).
 */
class ImpresionController extends Controller
{
    /**
     * Minutos durante los que se puede imprimir una contraseña temporal recién generada.
     */
    public const MINUTOS_CREDENCIALES = 15;

    private const CLAVE_SESION = 'credenciales_impresion';

    /**
     * Guarda la contraseña temporal (cifrada) en la sesión del superadministrador y devuelve el enlace a la hoja.
     * La contraseña nunca viaja en la URL.
     */
    public static function prepararCredenciales(User $usuario, string $password): string
    {
        $token = Str::random(40);
        $sesion = collect(session(self::CLAVE_SESION, []))
            ->filter(fn (array $c): bool => $c['expira'] > now()->timestamp)
            ->put($token, [
                'user_id' => $usuario->id,
                'password' => Crypt::encryptString($password),
                'expira' => now()->addMinutes(self::MINUTOS_CREDENCIALES)->timestamp,
            ]);

        session()->put(self::CLAVE_SESION, $sesion->all());

        return route('clinico.impresion.credenciales', $token);
    }

    public function credenciales(Request $request, string $token): View
    {
        abort_unless($request->user()->esSuperadmin(), 403);

        $datos = session(self::CLAVE_SESION.'.'.$token);
        abort_if($datos === null || $datos['expira'] < now()->timestamp, 404, __('La hoja ya no está disponible: genera una nueva contraseña temporal.'));

        $usuario = User::query()->findOrFail($datos['user_id']);

        return view('impresion.credenciales', [
            'usuario' => $usuario,
            'password' => Crypt::decryptString($datos['password']),
        ]);
    }

    public function registroPaciente(Paciente $paciente): View
    {
        Gate::authorize('update', $paciente);
        abort_unless($paciente->estado === EstadoPaciente::Pendiente, 404, __('El paciente ya se registró con su código.'));

        return view('impresion.registro-paciente', ['paciente' => $paciente]);
    }
}
