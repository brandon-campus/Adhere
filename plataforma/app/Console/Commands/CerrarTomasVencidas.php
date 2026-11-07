<?php

namespace App\Console\Commands;

use App\Services\MaterializadorDeTomas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tomas:cerrar-vencidas')]
#[Description('Marca como "sin registro" las tomas pendientes que vencieron sin respuesta del paciente')]
class CerrarTomasVencidas extends Command
{
    public function handle(MaterializadorDeTomas $materializador): int
    {
        $cerradas = $materializador->cerrarVencidas();

        $this->info("Tomas cerradas sin registro: {$cerradas}");

        return self::SUCCESS;
    }
}
