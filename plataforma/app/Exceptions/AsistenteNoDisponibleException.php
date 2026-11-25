<?php

namespace App\Exceptions;

use Exception;

/**
 * El proveedor del asistente no respondió (error o tiempo agotado). El paciente ve un mensaje
 * amable y puede reintentar; su pregunta no se guarda hasta que haya respuesta.
 */
class AsistenteNoDisponibleException extends Exception {}
