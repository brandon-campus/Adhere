<?php

namespace App\Console\Commands;

use App\Services\MaterializadorDeTomas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tomas:materializar')]
#[Description('Genera las tomas programadas de los próximos días a partir de las pautas vigentes')]
class MaterializarTomas extends Command
{
    public function handle(MaterializadorDeTomas $materializador): int
    {
        $creadas = $materializador->materializarHorizonte();

        $this->info("Tomas nuevas: {$creadas}");

        return self::SUCCESS;
    }
}
