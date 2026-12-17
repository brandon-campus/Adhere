<?php

namespace App\Enums;

/**
 * Dónde se ofrece una barrera en "¿Por qué no la has tomado?". Sin menú, solo sirve para clasificar
 * lo que detecta el asistente.
 */
enum MenuBarrera: string
{
    case Principal = 'principal';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Principal => 'Lista principal',
            self::Otro => 'Dentro de «Otro motivo»',
        };
    }
}
