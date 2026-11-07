<?php

namespace App\Observers;

use App\Models\Configuracion;
use App\Services\Ajustes;

/**
 * Invalida la caché de ajustes cuando cambia la configuración.
 */
class ConfiguracionObserver
{
    public function __construct(private Ajustes $ajustes) {}

    public function saved(Configuracion $configuracion): void
    {
        $this->ajustes->olvidar();
    }

    public function deleted(Configuracion $configuracion): void
    {
        $this->ajustes->olvidar();
    }
}
