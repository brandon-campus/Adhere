<?php

namespace App\Services\Asistente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use Illuminate\Support\Collection;

/**
 * Fuente de las respuestas del asistente. Hoy solo existe el simulado ("mock");
 * el agente real (LLM + RAG, Bloque 5) implementará este mismo contrato.
 */
interface ProveedorAsistente
{
    /**
     * Respuesta a la pregunta del paciente.
     *
     * @param  Collection<int, MensajeAsistente>  $historial  Mensajes anteriores, del más antiguo al más reciente.
     *
     * @throws AsistenteNoDisponibleException
     */
    public function responder(Paciente $paciente, ConversacionAsistente $conversacion, string $pregunta, Collection $historial): RespuestaAsistente;

    /**
     * Si las respuestas son simuladas (se avisa al paciente con una franja).
     */
    public function esSimulado(): bool;
}
