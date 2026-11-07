<?php

namespace App\Enums;

/** Roles del personal. `admin_centro` existe desde el MVP aunque su panel es Fase 2 (PRD §7). */
enum Rol: string
{
    case Superadmin = 'superadmin';
    case Medico = 'medico';
    case AdminCentro = 'admin_centro';

    public function etiqueta(): string
    {
        return __("enums.rol.{$this->value}");
    }
}
