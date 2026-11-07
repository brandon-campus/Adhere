<?php

namespace App\Enums;

enum OrigenToma: string
{
    case App = 'app';
    case Notificacion = 'notificacion';
    case Tardia = 'tardia';
}
