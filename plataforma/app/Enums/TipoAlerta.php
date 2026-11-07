<?php

namespace App\Enums;

enum TipoAlerta: string
{
    case Critica = 'critica';
    case SinRegistro = 'sin_registro';
    case Inventario = 'inventario';
}
