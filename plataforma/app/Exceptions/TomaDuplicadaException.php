<?php

namespace App\Exceptions;

use App\Models\Toma;
use Exception;

/**
 * El paciente ya registró esa toma, o una del mismo medicamento hace pocos minutos (PRD §5.2).
 * La app pide confirmación con un único aviso antes de registrar otra.
 */
class TomaDuplicadaException extends Exception
{
    /**
     * @param  Toma  $registrada  la toma ya registrada que provoca el aviso
     */
    public function __construct(public readonly Toma $registrada)
    {
        parent::__construct("Toma {$registrada->id} ya registrada.");
    }
}
