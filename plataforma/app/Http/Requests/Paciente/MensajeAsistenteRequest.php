<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pregunta del paciente al asistente, en una de sus conversaciones (o en la más reciente).
 */
class MensajeAsistenteRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:'.config('adhere.asistente.max_caracteres')],
            'conversacion_id' => [
                'nullable',
                'integer',
                Rule::exists('conversaciones_asistente', 'id')->where('paciente_id', $this->user('paciente')?->id),
            ],
        ];
    }
}
