<?php

namespace App\Console\Commands;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\TipoNotificacion;
use App\Models\Toma;
use App\Notifications\RecordatorioToma;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('avisos:tomas')]
#[Description('Envía el aviso push de las tomas que tocan ahora (pacientes con aviso "en cada toma")')]
class EnviarRecordatoriosToma extends Command
{
    /**
     * Minutos hacia atrás en los que todavía se avisa una toma (por si el programador se retrasa).
     */
    public const MARGEN_MINUTOS = 10;

    public function handle(): int
    {
        $enviados = 0;

        Toma::query()
            ->where('estado', EstadoToma::Pendiente)
            ->whereNull('notificada_at')
            ->whereBetween('programada_para', [now()->subMinutes(self::MARGEN_MINUTOS), now()])
            ->whereHas('tratamiento', fn (Builder $q): Builder => $q->where('activo', true)->where('seguimiento_app', true)
                ->whereHas('paciente', fn (Builder $q): Builder => $q
                    ->where('estado', EstadoPaciente::Activo)
                    ->where('tipo_notificacion', TipoNotificacion::Toma)
                    ->whereHas('pushSubscriptions')))
            ->with('tratamiento.farmaco', 'tratamiento.paciente')
            ->chunkById(100, function ($tomas) use (&$enviados): void {
                foreach ($tomas as $toma) {
                    $toma->tratamiento->paciente->notify(new RecordatorioToma($toma));
                    $toma->update(['notificada_at' => now()]);
                    $enviados++;
                }
            });

        $this->info("Avisos enviados: {$enviados}");

        return self::SUCCESS;
    }
}
