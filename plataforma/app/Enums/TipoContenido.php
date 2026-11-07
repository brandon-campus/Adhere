<?php

namespace App\Enums;

enum TipoContenido: string
{
    case Video = 'video';
    case Texto = 'texto';
    case Audio = 'audio';
}
