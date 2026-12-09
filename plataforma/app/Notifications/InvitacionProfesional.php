<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitación a un profesional: enlace de un solo uso (72 h) para crear su contraseña.
 * No incluye contraseñas ni datos de pacientes.
 */
class InvitacionProfesional extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $horas = (int) (config('auth.passwords.invitaciones.expire') / 60);

        return (new MailMessage)
            ->subject(__('Tu acceso a Adhere'))
            ->greeting(__('Hola, :nombre', ['nombre' => $notifiable->name]))
            ->line(__('Te han dado de alta en el panel clínico de Adhere. Para entrar, crea tu contraseña con este enlace:'))
            ->action(__('Crear mi contraseña'), route('clinico.invitacion.show', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line(__('El enlace sirve una sola vez y caduca en :horas horas. Si caduca, pide uno nuevo al administrador.', ['horas' => $horas]))
            ->line(__('Tu usuario es tu correo: :email', ['email' => $notifiable->email]));
    }
}
