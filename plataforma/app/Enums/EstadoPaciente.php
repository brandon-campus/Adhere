<?php

namespace App\Enums;

enum EstadoPaciente: string
{
    /** Código generado por el profesional, todavía no canjeado en la app. */
    case Pendiente = 'pendiente';
    case Activo = 'activo';
    case Inactivo = 'inactivo';
}
