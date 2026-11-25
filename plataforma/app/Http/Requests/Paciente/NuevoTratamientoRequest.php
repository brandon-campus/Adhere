<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Añadir un medicamento desde Mi perfil. El horario se ajusta después en Tratamiento.
 */
class NuevoTratamientoRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'farmaco_id' => [
                'required', 'integer',
                Rule::exists('farmacos', 'id')->where('activo', true)->where('pendiente_revision', false),
                Rule::unique('tratamientos', 'farmaco_id')->where('paciente_id', $this->user('paciente')->id)->where('activo', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'farmaco_id.unique' => __('Ya tienes este medicamento.'),
        ];
    }
}
