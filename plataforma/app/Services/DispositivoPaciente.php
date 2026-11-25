<?php

namespace App\Services;

use App\Enums\EstadoPaciente;
use App\Models\Paciente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as CookieHttp;

/**
 * Vincula el navegador del paciente con su cuenta mediante un token guardado en una cookie.
 * Solo un dispositivo a la vez: vincular uno nuevo invalida el anterior.
 */
class DispositivoPaciente
{
    /**
     * Genera un token nuevo, inicia sesión y encola la cookie del dispositivo.
     */
    public function vincular(Paciente $paciente): void
    {
        $token = Str::random(64);

        $paciente->forceFill([
            'dispositivo_token_hash' => hash('sha256', $token),
            'ultima_actividad_at' => now(),
        ])->save();

        // El dispositivo anterior deja de recibir avisos; el nuevo se suscribe al dar permiso.
        $paciente->pushSubscriptions()->delete();

        Auth::guard('paciente')->login($paciente);
        Cookie::queue($this->cookie($token));
    }

    /**
     * Paciente activo al que pertenece un token de dispositivo.
     */
    public function pacienteDelToken(?string $token): ?Paciente
    {
        if (blank($token)) {
            return null;
        }

        return Paciente::query()
            ->where('dispositivo_token_hash', hash('sha256', $token))
            ->where('estado', EstadoPaciente::Activo)
            ->first();
    }

    /**
     * Cierra la sesión en este navegador. No toca las suscripciones push: si el token dejó de
     * ser válido porque se vinculó otro móvil, esas suscripciones pertenecen al móvil nuevo.
     */
    public function olvidar(): void
    {
        Auth::guard('paciente')->logout();
        Cookie::queue(Cookie::forget(config('adhere.cookie_dispositivo')));
    }

    private function cookie(string $token): CookieHttp
    {
        return Cookie::make(
            name: config('adhere.cookie_dispositivo'),
            value: $token,
            minutes: config('adhere.dias_cookie_dispositivo') * 24 * 60,
            httpOnly: true,
            sameSite: 'lax',
        );
    }
}
