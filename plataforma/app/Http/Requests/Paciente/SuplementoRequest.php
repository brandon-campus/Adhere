<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Añadir un suplemento desde Tratamiento: solo el nombre.
 */
class SuplementoRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => __('Escribe el nombre del suplemento.'),
        ];
    }
}
