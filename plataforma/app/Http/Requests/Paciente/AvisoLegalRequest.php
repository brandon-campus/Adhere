<?php

namespace App\Http\Requests\Paciente;

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Consentimiento a la política de privacidad: la casilla y la versión que el paciente leyó.
 */
class AvisoLegalRequest extends FormRequest
{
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
            'acepto' => ['accepted'],
            // Si se publicó otra versión mientras leía, tiene que leer la nueva.
            'politica_id' => ['required', Rule::in([AvisoLegal::vigente(TipoDocumentoLegal::Privacidad)?->id])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'acepto.accepted' => __('Debes marcar la casilla para continuar.'),
            'politica_id.*' => __('La política de privacidad ha cambiado. Vuelve a leerla, por favor.'),
        ];
    }
}
