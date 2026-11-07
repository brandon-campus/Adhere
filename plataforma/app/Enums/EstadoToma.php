<?php

namespace App\Enums;

enum EstadoToma: string
{
    /** Programada, todavía sin respuesta del paciente. */
    case Pendiente = 'pendiente';
    case Tomada = 'tomada';
    /** El paciente indicó que no la tomó (con barrera). */
    case NoTomada = 'no_tomada';
    /** Venció sin que el paciente registrara nada. Distinta de NoTomada para el estudio. */
    case SinRegistro = 'sin_registro';
}
