<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Datos personales del paciente que viven en el servidor: sus enfermedades.
 * El nombre se edita solo en el dispositivo.
 */
class DatosPerfilRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enfermedades' => ['required', 'array', 'min:1'],
            'enfermedades.*' => ['integer', Rule::exists('enfermedades', 'id')->where('activa', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'enfermedades.required' => __('Selecciona al menos una enfermedad.'),
        ];
    }
}
