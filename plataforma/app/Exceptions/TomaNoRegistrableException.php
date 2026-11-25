<?php

namespace App\Exceptions;

use Exception;

/**
 * La toma no se puede registrar: ya estaba registrada o todavía falta demasiado para su hora.
 */
class TomaNoRegistrableException extends Exception {}
