<?php

namespace App\Http\Requests\Clinico;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CambiarPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password_actual' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:password_actual', Password::min(12)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'password_actual' => __('contraseña actual'),
            'password' => __('contraseña nueva'),
        ];
    }
}
