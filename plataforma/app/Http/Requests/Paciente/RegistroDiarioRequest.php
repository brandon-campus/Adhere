<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Registro de todas las tomas del día a la vez: `tomas[id][estado]` y, si no la tomó, `tomas[id][motivo]`.
 */
class RegistroDiarioRequest extends FormRequest
{
    public const TOMADA = 'tomada';

    public const NO_TOMADA = 'no_tomada';

    /**
     * Toma que todavía no toca: se deja sin registrar.
     */
    public const PENDIENTE = 'pendiente';

    /**
     * @return array<string, ValidationRule|array<mixed>|object|string>
     */
    public function rules(): array
    {
        return [
            'tomas' => ['required', 'array', 'max:100'],
            'tomas.*' => ['array'],
            'tomas.*.estado' => ['required', Rule::in([self::TOMADA, self::NO_TOMADA, self::PENDIENTE])],
            'tomas.*.motivo' => Rule::forEach(fn (mixed $valor, string $atributo): array => [
                'exclude_unless:'.Str::replaceEnd('.motivo', '.estado', $atributo).','.self::NO_TOMADA,
                'required',
                ...BarrerasRequest::reglasMotivo($valor),
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tomas.*.motivo.required' => __('Elige un motivo.'),
        ];
    }

    /**
     * Respuesta de cada toma. Las que siguen pendientes no se incluyen.
     *
     * @return array<int, array{tomada: bool, barrera_id: int|null}>
     */
    public function respuestas(): array
    {
        return collect($this->validated('tomas'))
            ->reject(fn (array $fila): bool => $fila['estado'] === self::PENDIENTE)
            ->map(fn (array $fila): array => [
                'tomada' => $fila['estado'] === self::TOMADA,
                'barrera_id' => in_array($fila['motivo'] ?? null, [null, BarrerasRequest::OTRA], true) ? null : (int) $fila['motivo'],
            ])
            ->all();
    }
}
