<?php

namespace App\Enums;

use Illuminate\Support\Str;

/** Las 5 dimensiones de adherencia de la OMS (PRD §5.2.1). */
enum DimensionOms: string
{
    case Paciente = 'paciente';
    case Tratamiento = 'tratamiento';
    case Enfermedad = 'enfermedad';
    case Sistema = 'sistema';
    case Socioeconomica = 'socioeconomica';

    public function etiqueta(): string
    {
        return __("enums.dimension_oms.{$this->value}");
    }

    /**
     * Dimensión a partir del texto libre del asistente ("Factores socioeconómicos", "Sistema sanitario"…).
     * Null si no se reconoce.
     */
    public static function desdeTexto(string $texto): ?self
    {
        $texto = Str::of($texto)->ascii()->lower();

        return match (true) {
            $texto->contains(['socio', 'econom']) => self::Socioeconomica,
            $texto->contains(['sistema', 'sanitari', 'asistencia']) => self::Sistema,
            $texto->contains(['tratamiento', 'terapia', 'medicacion']) => self::Tratamiento,
            $texto->contains(['enfermedad', 'patologia']) => self::Enfermedad,
            $texto->contains('paciente') => self::Paciente,
            default => null,
        };
    }
}
