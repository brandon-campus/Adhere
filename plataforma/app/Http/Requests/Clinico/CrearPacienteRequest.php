<?php

namespace App\Http\Requests\Clinico;

use App\Models\Paciente;
use App\Services\CodigosPaciente;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de un paciente desde el panel clínico. Solo se envía el código:
 * el nombre lo guarda el navegador del profesional y nunca llega al servidor.
 */
class CrearPacienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Paciente::class);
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
            'codigo' => [
                'required',
                'regex:'.app(CodigosPaciente::class)->patron($this->user()->centro),
                Rule::unique('pacientes', 'codigo'),
            ],
            'carga' => ['required', Rule::in(['medico', 'paciente'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.regex' => __('El código debe tener el formato de tu centro: PAC-:centro-NNN.', ['centro' => $this->user()->centro?->codigo]),
            'codigo.unique' => __('Ese código ya está en uso. Genera otro.'),
        ];
    }
}
