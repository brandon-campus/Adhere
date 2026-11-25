<?php

namespace App\Enums;

/**
 * Revisión del médico sobre una barrera que detectó el asistente.
 */
enum EstadoBarreraDetectada: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case Descartada = 'descartada';

    public function etiqueta(): string
    {
        return __("enums.estado_barrera_detectada.{$this->value}");
    }
}
