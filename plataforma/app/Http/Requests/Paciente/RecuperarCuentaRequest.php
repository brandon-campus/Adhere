<?php

namespace App\Http\Requests\Paciente;

use App\Enums\EstadoPaciente;
use App\Models\Paciente;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Iniciar sesión en otro dispositivo con código + PIN [A CONFIRMAR mecanismo].
 */
class RecuperarCuentaRequest extends FormRequest
{
    public const MAX_INTENTOS = 5;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['codigo' => strtoupper(trim((string) $this->input('codigo')))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20'],
            'pin' => ['required', 'digits:4'],
        ];
    }

    /**
     * Devuelve el paciente si código y PIN son correctos, con límite de intentos.
     *
     * @throws ValidationException
     */
    public function pacienteAutenticado(): Paciente
    {
        $clave = 'recuperar|'.$this->input('codigo').'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            throw ValidationException::withMessages([
                'codigo' => __('Demasiados intentos. Vuelve a intentarlo en :segundos segundos.', ['segundos' => RateLimiter::availableIn($clave)]),
            ]);
        }

        $paciente = Paciente::query()
            ->where('codigo', $this->input('codigo'))
            ->where('estado', EstadoPaciente::Activo)
            ->first();

        if ($paciente === null || ! Hash::check($this->input('pin'), (string) $paciente->pin_hash)) {
            RateLimiter::hit($clave);

            throw ValidationException::withMessages(['codigo' => __('El código o el PIN no son correctos.')]);
        }

        RateLimiter::clear($clave);

        return $paciente;
    }
}
