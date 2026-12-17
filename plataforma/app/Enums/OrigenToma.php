<?php

namespace App\Enums;

enum OrigenToma: string
{
    case App = 'app';
    case Notificacion = 'notificacion';
    case Tardia = 'tardia';
    /** Registro conjunto al final del día: la hora de registro no indica cuándo se tomó. */
    case RegistroDiario = 'registro_diario';
}
