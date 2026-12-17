<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "¿Por qué no la has tomado?": un solo motivo, del catálogo u "Otra cosa distinta".
 */
class BarrerasRequest extends FormRequest
{
    /**
     * Valor de "Otra cosa distinta": no corresponde a ninguna barrera del catálogo.
     */
    public const OTRA = 'otra';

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
            'motivo' => ['required', ...self::reglasMotivo($this->input('motivo'))],
        ];
    }

    /**
     * "Otra cosa distinta" o un motivo de los que se ofrecen al paciente.
     *
     * @return list<mixed>
     */
    public static function reglasMotivo(mixed $motivo): array
    {
        return $motivo === self::OTRA
            ? []
            : ['integer', Rule::exists('barreras', 'id')->where('activa', true)->whereNotNull('menu')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => __('Elige un motivo.'),
        ];
    }

    /**
     * Barrera elegida, o null si es "Otra cosa distinta".
     */
    public function barreraId(): ?int
    {
        return $this->validated('motivo') === self::OTRA ? null : (int) $this->validated('motivo');
    }
}
