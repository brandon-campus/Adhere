<?php

namespace App\Http\Middleware;

use App\Enums\EstadoPaciente;
use App\Services\DispositivoPaciente;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recupera la sesión del paciente a partir de la cookie de su dispositivo,
 * cierra la sesión si el dispositivo dejó de ser válido y aplica su idioma.
 */
class ReconocerDispositivoPaciente
{
    public function __construct(private DispositivoPaciente $dispositivo) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('paciente');
        $token = $request->cookie(config('adhere.cookie_dispositivo'));
        $paciente = $guard->user();

        if ($paciente !== null) {
            $tokenValido = $token !== null && hash_equals((string) $paciente->dispositivo_token_hash, hash('sha256', $token));

            if ($paciente->estado !== EstadoPaciente::Activo || ! $tokenValido) {
                $this->dispositivo->olvidar();
                $paciente = null;
            }
        } elseif (($deCookie = $this->dispositivo->pacienteDelToken($token)) !== null) {
            $guard->login($deCookie);
            $paciente = $deCookie;
        }

        app()->setLocale($paciente?->idioma ?? $request->session()->get('paciente.idioma', config('app.locale')));

        return $next($request);
    }
}
