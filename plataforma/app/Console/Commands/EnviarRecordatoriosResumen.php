<?php

namespace App\Console\Commands;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\TipoNotificacion;
use App\Models\Paciente;
use App\Notifications\RecordatorioResumen;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('avisos:resumen {tipo : diaria o semanal}')]
#[Description('Envía el recordatorio resumen a los pacientes con ese tipo de aviso [A CONFIRMAR significado]')]
class EnviarRecordatoriosResumen extends Command
{
    public function handle(): int
    {
        $tipo = TipoNotificacion::tryFrom($this->argument('tipo'));

        if (! in_array($tipo, [TipoNotificacion::Diaria, TipoNotificacion::Semanal], true)) {
            $this->error('Tipo no válido. Usa: diaria o semanal.');

            return self::INVALID;
        }

        $diaria = $tipo === TipoNotificacion::Diaria;
        $enviados = 0;

        Paciente::query()
            ->where('estado', EstadoPaciente::Activo)
            ->where('tipo_notificacion', $tipo)
            ->whereHas('pushSubscriptions')
            ->withCount(['tomas as tomas_hoy' => fn ($q) => $q
                ->where('tratamientos.seguimiento_app', true)
                ->whereBetween('programada_para', [today(), today()->endOfDay()])
                // El diario llega al final del día: solo cuentan las tomas que faltan por registrar.
                ->when($diaria, fn ($q) => $q->whereIn('tomas.estado', [EstadoToma::Pendiente, EstadoToma::SinRegistro]))])
            ->chunkById(100, function ($pacientes) use (&$enviados, $diaria): void {
                foreach ($pacientes as $paciente) {
                    if ($paciente->tomas_hoy === 0) {
                        continue;
                    }

                    $paciente->notify(new RecordatorioResumen($paciente->tomas_hoy, $diaria));
                    $enviados++;
                }
            });

        $this->info("Recordatorios enviados: {$enviados}");

        return self::SUCCESS;
    }
}
