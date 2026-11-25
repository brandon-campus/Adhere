<?php

namespace App\Http\Requests\Paciente;

use App\Enums\EstadoPaciente;
use App\Models\Paciente;
use App\Services\Ajustes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Paso 1 del registro: código del paciente, PIN de recuperación y enfermedades.
 * El nombre del paciente NO forma parte de este formulario: se guarda solo en el dispositivo.
 */
class PerfilRequest extends FormRequest
{
    public const MAX_CODIGOS_FALLIDOS = 10;

    public const BLOQUEO_SEGUNDOS = 900;

    private ?Paciente $paciente = null;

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
            'codigo' => ['required', 'regex:/^PAC-[A-Z]{3}-\d{3}$/'],
            'pin' => ['required', 'digits:4', 'confirmed'],
            'telefono' => [Rule::excludeIf(! app(Ajustes::class)->get('telefono_habilitado')), 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ]{6,20}$/'],
            'enfermedades' => ['nullable', 'array'],
            'enfermedades.*' => ['integer', Rule::exists('enfermedades', 'id')->where('activa', true)],
        ];
    }

    /**
     * Comprueba que el código exista y se pueda usar.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('codigo')) {
                return;
            }

            // Los códigos son cortos: se limita cuántos códigos inexistentes o no disponibles
            // se pueden probar desde una misma conexión, para que no se puedan ir adivinando.
            $clave = 'registro-codigo|'.$this->ip();

            if (RateLimiter::tooManyAttempts($clave, self::MAX_CODIGOS_FALLIDOS)) {
                $validator->errors()->add('codigo', __('Demasiados intentos. Vuelve a intentarlo en :minutos minutos.', ['minutos' => (int) ceil(RateLimiter::availableIn($clave) / 60)]));

                return;
            }

            $this->paciente = Paciente::query()->where('codigo', $this->input('codigo'))->first();

            if ($this->paciente?->estado !== EstadoPaciente::Pendiente) {
                RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);
            }

            $mensaje = match ($this->paciente?->estado) {
                null => __('Este código no existe. Revísalo o pide uno nuevo a tu profesional sanitario.'),
                EstadoPaciente::Activo => __('Este código ya está en uso en otro móvil. Usa «Iniciar sesión» con tu PIN o pide un código nuevo.'),
                EstadoPaciente::Inactivo => __('Este código está desactivado. Consulta con tu profesional sanitario.'),
                EstadoPaciente::Pendiente => null,
            };

            if ($mensaje !== null) {
                $validator->errors()->add('codigo', $mensaje);

                return;
            }

            if (blank($this->input('enfermedades')) && $this->enfermedadesPrecargadas() === []) {
                $validator->errors()->add('enfermedades', __('Selecciona al menos una enfermedad.'));
            }
        }];
    }

    /**
     * Enfermedades marcadas por el profesional al generar el código. No se muestran antes de
     * validar el código (los códigos son adivinables y serían una fuga de datos de salud):
     * se suman a las que elija el paciente.
     *
     * @return list<int>
     */
    public function enfermedadesPrecargadas(): array
    {
        return $this->paciente?->enfermedades()->where('activa', true)->pluck('enfermedades.id')->all() ?? [];
    }

    /**
     * Enfermedades elegidas por el paciente más las precargadas por el profesional.
     *
     * @return list<int>
     */
    public function enfermedades(): array
    {
        return collect($this->validated('enfermedades') ?? [])
            ->map(fn ($id): int => (int) $id)
            ->merge($this->enfermedadesPrecargadas())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => __('Escribe el código que te dio tu profesional sanitario.'),
            'codigo.regex' => __('El código tiene este formato: PAC-TGN-001.'),
            'pin.digits' => __('El PIN debe tener 4 números.'),
            'pin.confirmed' => __('Los dos PIN no coinciden.'),
            'enfermedades.required' => __('Selecciona al menos una enfermedad.'),
        ];
    }

    public function paciente(): Paciente
    {
        return $this->paciente;
    }
}
