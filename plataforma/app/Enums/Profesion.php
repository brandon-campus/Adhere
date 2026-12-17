<?php

namespace App\Enums;

/** Profesión del profesional sanitario. Solo informativa: los permisos dependen del rol. */
enum Profesion: string
{
    case Medicina = 'medicina';
    case Enfermeria = 'enfermeria';
    case Farmacia = 'farmacia';

    public function etiqueta(): string
    {
        return __("enums.profesion.{$this->value}");
    }
}
