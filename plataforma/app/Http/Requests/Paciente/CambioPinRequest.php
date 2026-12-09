<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PIN nuevo que elige el paciente después de un restablecimiento.
 */
class CambioPinRequest extends FormRequest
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
            'pin' => ['required', 'digits:4', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin.required' => __('El PIN debe tener 4 números.'),
            'pin.digits' => __('El PIN debe tener 4 números.'),
            'pin.confirmed' => __('Los dos PIN no coinciden.'),
        ];
    }
}
