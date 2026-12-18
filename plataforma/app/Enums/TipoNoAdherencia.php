<?php

namespace App\Enums;

/** Si el paciente decide no tomar la medicación (intencional) o no llega a tomarla por otra causa. */
enum TipoNoAdherencia: string
{
    case Intencional = 'intencional';
    case NoIntencional = 'no_intencional';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Intencional => 'Intencional',
            self::NoIntencional => 'No intencional',
        };
    }
}
