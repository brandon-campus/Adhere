<?php

namespace App\Services\Asistente;

/**
 * Respuesta del proveedor del asistente.
 */
final readonly class RespuestaAsistente
{
    /**
     * @param  list<array{documento: string, extracto: string|null}>  $fuentes
     */
    public function __construct(
        public string $texto,
        public array $fuentes = [],
    ) {}
}
