<?php

namespace App\Notifications;

use App\Models\Paciente;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Recordatorio resumen para los avisos diarios, semanales o quincenales [A CONFIRMAR significado].
 */
class RecordatorioResumen extends Notification
{
    use Queueable;

    public function __construct(public int $tomasHoy) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(Paciente $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(__('Recuerda registrar tus tomas', locale: $notifiable->idioma))
            ->body(trans_choice('Hoy tienes :count toma programada.|Hoy tienes :count tomas programadas.', $this->tomasHoy, [], $notifiable->idioma))
            ->icon(asset('iconos/icono-192.png'))
            ->tag('resumen')
            ->lang($notifiable->idioma)
            ->data(['url' => route('paciente.inicio')]);
    }
}
