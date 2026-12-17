<?php

namespace App\Notifications;

use App\Models\Paciente;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Recordatorio resumen para los avisos diarios o semanales [A CONFIRMAR significado].
 */
class RecordatorioResumen extends Notification
{
    use Queueable;

    /**
     * @param  bool  $diario  aviso diario: cuenta las tomas sin registrar y abre el registro del día
     */
    public function __construct(public int $tomasHoy, public bool $diario = false) {}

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
            ->body($this->diario
                ? trans_choice('Te queda :count toma de hoy por registrar.|Te quedan :count tomas de hoy por registrar.', $this->tomasHoy, [], $notifiable->idioma)
                : trans_choice('Hoy tienes :count toma programada.|Hoy tienes :count tomas programadas.', $this->tomasHoy, [], $notifiable->idioma))
            ->icon(asset('iconos/icono-192.png'))
            ->tag('resumen')
            ->lang($notifiable->idioma)
            ->data(['url' => route($this->diario ? 'paciente.registro-diario' : 'paciente.inicio')]);
    }
}
