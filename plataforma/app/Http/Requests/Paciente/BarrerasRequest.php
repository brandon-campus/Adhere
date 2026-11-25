<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "¿Por qué no la has tomado?": una o varias barreras y/o un motivo libre.
 */
class BarrerasRequest extends FormRequest
{
    /**
     * Solo el propio paciente registra sus tomas; se comprueba antes de validar.
     */
    public function authorize(): bool
    {
        return $this->route('toma')->tratamiento->paciente_id === $this->user('paciente')?->id;
    }

    /**
     * Para cualquier otro paciente, la toma no existe.
     */
    protected function failedAuthorization(): never
    {
        throw new NotFoundHttpException;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'barreras' => ['nullable', 'array', 'required_without:otro'],
            'barreras.*' => ['integer', Rule::exists('barreras', 'id')->where('activa', true)],
            'otro' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'barreras.required_without' => __('Elige al menos un motivo.'),
        ];
    }
}
