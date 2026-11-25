<?php

namespace App\Exceptions;

use Exception;

/**
 * El paciente ya registró una toma del mismo medicamento hace pocos minutos (PRD §5.2).
 */
class TomaDuplicadaException extends Exception
{
    public function __construct(public readonly int $minutos)
    {
        parent::__construct("Toma del mismo medicamento registrada hace {$minutos} minutos.");
    }
}
