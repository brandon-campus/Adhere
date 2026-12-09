<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InvitacionProfesional;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;

/**
 * Invitación por correo a un profesional (en lugar de enviar la contraseña):
 * enlace de un solo uso que caduca en 72 h y lleva a crear la contraseña.
 * Usa el broker de contraseñas "invitaciones" (tabla password_reset_tokens): una invitación nueva
 * reemplaza a la anterior y el token se borra al usarlo.
 */
class InvitacionesProfesional
{
    public const BROKER = 'invitaciones';

    public function enviar(User $usuario): void
    {
        $usuario->notify(new InvitacionProfesional($this->broker()->createToken($usuario)));
    }

    public function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker(self::BROKER);
    }
}
