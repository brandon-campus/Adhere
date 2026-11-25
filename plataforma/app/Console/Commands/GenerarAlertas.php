<?php

namespace App\Console\Commands;

use App\Services\GeneradorDeAlertas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alertas:generar')]
#[Description('Recalcula las alertas críticas del panel clínico (adherencia baja, días sin registro, medicación agotada)')]
class GenerarAlertas extends Command
{
    public function handle(GeneradorDeAlertas $generador): int
    {
        ['creadas' => $creadas, 'eliminadas' => $eliminadas] = $generador->sincronizar();

        $this->info("Alertas nuevas: {$creadas} · resueltas: {$eliminadas}");

        return self::SUCCESS;
    }
}
