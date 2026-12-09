<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pregunta del paciente al asistente. Siempre va a su única conversación.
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
        ];
    }
}
