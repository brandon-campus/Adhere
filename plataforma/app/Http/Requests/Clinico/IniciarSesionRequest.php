<?php

namespace App\Http\Requests\Clinico;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IniciarSesionRequest extends FormRequest
{
    public const MAX_INTENTOS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Autentica al profesional con límite de intentos (PRD §4.6).
     * Las cuentas bloqueadas o dadas de baja no pueden entrar.
     *
     * @throws ValidationException
     */
    public function autenticar(): void
    {
        $this->asegurarQueNoEstaLimitado();

        $credenciales = [...$this->only('email', 'password'), 'bloqueado_at' => null];

        if (! Auth::guard('web')->attempt($credenciales)) {
            RateLimiter::hit($this->claveLimite());

            throw ValidationException::withMessages([
                'email' => __('El correo o la contraseña no son correctos.'),
            ]);
        }

        RateLimiter::clear($this->claveLimite());
    }

    /**
     * @throws ValidationException
     */
    private function asegurarQueNoEstaLimitado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->claveLimite(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'email' => __('Demasiados intentos. Vuelve a intentarlo en :segundos segundos.', [
                'segundos' => RateLimiter::availableIn($this->claveLimite()),
            ]),
        ]);
    }

    private function claveLimite(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
