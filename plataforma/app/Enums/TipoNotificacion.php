<?php

namespace App\Enums;

/** [A CONFIRMAR] significado exacto de cada tipo (ver DECISIONES.md). */
enum TipoNotificacion: string
{
    case Toma = 'toma';
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    case Quincenal = 'quincenal';
}
