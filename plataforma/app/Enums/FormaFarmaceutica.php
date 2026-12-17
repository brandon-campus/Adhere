<?php

namespace App\Enums;

/** Forma farmacéutica del medicamento que toma el paciente. */
enum FormaFarmaceutica: string
{
    case Comprimido = 'comprimido';
    case Bucodispersable = 'bucodispersable';
    case Capsula = 'capsula';
    case SolucionOral = 'solucion_oral';
    case Gotas = 'gotas';
    case Sobre = 'sobre';
    case Inhalador = 'inhalador';
    case Inyectable = 'inyectable';
    case Parche = 'parche';
    case Topica = 'topica';
    case Otra = 'otra';

    public function etiqueta(): string
    {
        return __("enums.forma_farmaceutica.{$this->value}");
    }
}
