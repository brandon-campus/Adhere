<?php

namespace App\Notifications;

use App\Models\Paciente;
use App\Models\Toma;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Aviso push a la hora de una toma. Al tocarlo se abre Inicio con "¿Tomaste…?" (2 toques).
 * No incluye datos identificativos: solo el medicamento, la dosis y la hora.
 */
class RecordatorioToma extends Notification
{
    use Queueable;

    public function __construct(public Toma $toma) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(Paciente $notifiable, Notification $notification): WebPushMessage
    {
        $tratamiento = $this->toma->tratamiento;

        return (new WebPushMessage)
            ->title(__('Hora de tu medicación', locale: $notifiable->idioma))
            ->body(__(':medicamento · :dosis · :hora', [
                'medicamento' => $tratamiento->farmaco->nombre_comercial,
                'dosis' => $tratamiento->dosis(),
                'hora' => $this->toma->programada_para->format('H:i'),
            ], $notifiable->idioma))
            ->icon(asset('iconos/icono-192.png'))
            ->badge(asset('iconos/icono-192.png'))
            ->tag('toma-'.$this->toma->id)
            ->lang($notifiable->idioma)
            ->requireInteraction()
            ->data(['url' => route('paciente.inicio', ['toma' => $this->toma->id])]);
    }
}
