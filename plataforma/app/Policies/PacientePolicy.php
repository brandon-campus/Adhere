<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Paciente;
use App\Models\User;

/**
 * Un médico solo accede a los pacientes de su centro vinculados a él.
 * El superadministrador accede a todos (PRD §3).
 */
class PacientePolicy
{
    /**
     * Personal bloqueado o dado de baja: sin acceso a nada.
     */
    public function before(User $user): ?bool
    {
        if ($user->estaBloqueado() || $user->trashed()) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->rol, [Rol::Superadmin, Rol::Medico], true);
    }

    public function view(User $user, Paciente $paciente): bool
    {
        return $this->esSuyo($user, $paciente);
    }

    public function create(User $user): bool
    {
        return $user->rol === Rol::Medico && $user->centro_id !== null;
    }

    public function update(User $user, Paciente $paciente): bool
    {
        return $this->esSuyo($user, $paciente);
    }

    /**
     * Exportar datos seudonimizados para el estudio.
     */
    public function export(User $user): bool
    {
        return $this->viewAny($user);
    }

    private function esSuyo(User $user, Paciente $paciente): bool
    {
        if ($user->rol === Rol::Superadmin) {
            return true;
        }

        return $user->rol === Rol::Medico
            && $user->centro_id !== null
            && $paciente->centro_id === $user->centro_id
            && $paciente->medico_id === $user->id;
    }
}
