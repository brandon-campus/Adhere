<?php

namespace App\Enums;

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
}
