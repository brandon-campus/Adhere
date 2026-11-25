<?php

namespace App\Services;

use App\Models\AuditoriaAcceso;
use App\Models\SolicitudEliminacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Atiende una solicitud de eliminación de datos (RGPD, PRD §5.8): borra al paciente
 * y, en cascada, sus tratamientos, tomas, barreras, consentimientos, alertas,
 * intervenciones, notas y conversaciones. La solicitud conserva solo el código.
 */
class EliminacionDatosPaciente
{
    public function procesar(SolicitudEliminacion $solicitud, User $responsable, ?string $ip = null): void
    {
        DB::transaction(function () use ($solicitud, $responsable, $ip): void {
            $paciente = $solicitud->paciente;

            AuditoriaAcceso::query()->create([
                'user_id' => $responsable->id,
                'paciente_id' => null,
                'accion' => "eliminar_datos:{$solicitud->codigo_paciente}",
                'ip' => $ip,
            ]);

            if ($paciente !== null) {
                $paciente->pushSubscriptions()->delete();
                $paciente->delete();
            }

            $solicitud->update([
                'estado' => 'procesada',
                'procesada_at' => now(),
                'procesada_por' => $responsable->id,
            ]);
        });
    }

    public function rechazar(SolicitudEliminacion $solicitud, User $responsable): void
    {
        $solicitud->update([
            'estado' => 'rechazada',
            'procesada_at' => now(),
            'procesada_por' => $responsable->id,
        ]);
    }
}
