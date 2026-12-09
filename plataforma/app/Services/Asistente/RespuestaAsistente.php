<?php

namespace App\Services\Asistente;

/**
 * Respuesta del proveedor del asistente.
 * Al paciente solo se le muestra `texto`. Las barreras, la intervención y la recomendación
 * son para el panel clínico y nunca llegan al navegador del paciente.
 */
final readonly class RespuestaAsistente
{
    /**
     * @param  list<array{documento: string, extracto: string|null}>  $fuentes
     * @param  list<array{dimension: string, subbarrera: string, medicamento: string|null}>  $barreras
     */
    public function __construct(
        public string $texto,
        public array $fuentes = [],
        public array $barreras = [],
        public ?string $intervencion = null,
        public ?string $recomendacionProfesional = null,
        public bool $alarma = false,
    ) {}
}
