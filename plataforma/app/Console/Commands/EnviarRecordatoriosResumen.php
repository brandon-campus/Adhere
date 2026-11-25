<?php

namespace App\Console\Commands;

use App\Enums\EstadoPaciente;
use App\Enums\TipoNotificacion;
use App\Models\Paciente;
use App\Notifications\RecordatorioResumen;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('avisos:resumen {tipo : diaria, semanal o quincenal}')]
#[Description('Envía el recordatorio resumen a los pacientes con ese tipo de aviso [A CONFIRMAR significado]')]
class EnviarRecordatoriosResumen extends Command
{
    public function handle(): int
    {
        $tipo = TipoNotificacion::tryFrom($this->argument('tipo'));

        if (! in_array($tipo, [TipoNotificacion::Diaria, TipoNotificacion::Semanal, TipoNotificacion::Quincenal], true)) {
            $this->error('Tipo no válido. Usa: diaria, semanal o quincenal.');

            return self::INVALID;
        }

        $enviados = 0;

        Paciente::query()
            ->where('estado', EstadoPaciente::Activo)
            ->where('tipo_notificacion', $tipo)
            ->whereHas('pushSubscriptions')
            ->withCount(['tomas as tomas_hoy' => fn ($q) => $q->whereBetween('programada_para', [today(), today()->endOfDay()])])
            ->chunkById(100, function ($pacientes) use ($tipo, &$enviados): void {
                foreach ($pacientes as $paciente) {
                    // Quincenal: semanas alternas contadas desde que vinculó la app.
                    $semanas = (int) round($paciente->vinculado_at?->copy()->startOfWeek()->diffInWeeks(now()->startOfWeek()) ?? 0);

                    if ($tipo === TipoNotificacion::Quincenal && $semanas % 2 !== 0) {
                        continue;
                    }

                    if ($paciente->tomas_hoy === 0) {
                        continue;
                    }

                    $paciente->notify(new RecordatorioResumen($paciente->tomas_hoy));
                    $enviados++;
                }
            });

        $this->info("Recordatorios enviados: {$enviados}");

        return self::SUCCESS;
    }
}
