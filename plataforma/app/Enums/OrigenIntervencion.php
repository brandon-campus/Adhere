<?php

namespace App\Enums;

/**
 * Quién registró la intervención: el profesional (manual) o el asistente de Adhere.
 */
enum OrigenIntervencion: string
{
    case Profesional = 'profesional';
    case Asistente = 'asistente';
}
