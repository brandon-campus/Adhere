<?php

namespace App\Http\Requests\Clinico;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Intervención registrada manualmente por el profesional (PRD §5.9).
 */
class IntervencionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('paciente'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'texto' => ['required', 'string', 'max:1000'],
        ];
    }
}
