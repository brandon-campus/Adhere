<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * "Modificar alarmas": horas, días y duración (PRD §5.3).
 */
class PautaRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'horas' => ['required', 'array', 'min:1', 'max:8'],
            'horas.*' => ['required', 'date_format:H:i'],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['integer', 'between:1,7'],
            'duracion_unidad' => ['required', Rule::in(['indefinido', 'dias', 'semanas', 'meses'])],
            'duracion_valor' => ['nullable', 'required_unless:duracion_unidad,indefinido', 'integer', 'between:1,365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'horas.required' => __('Indica al menos una hora.'),
            'dias.required' => __('Elige al menos un día.'),
            'duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
