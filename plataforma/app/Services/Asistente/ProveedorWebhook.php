<?php

namespace App\Services\Asistente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Asistente de Adhere en n8n (driver "webhook"). Envía la pregunta por POST y espera la respuesta.
 *
 * Petición (solo esto; ni código, ni nombre, ni teléfono, ni historial: n8n guarda la memoria por conversación):
 *   { pregunta, conversacion_id, medicamentos: [{nombre, principio_activo}], idioma }
 *
 * Respuesta obligatoria: JSON con `respuesta` (texto no vacío) y `alarma` (booleano).
 * Opcional: `barreras` [{dimension, subbarrera, medicamento|null}], `intervencion`, `recomendacion_profesional`, `fuentes`.
 * Cualquier otra cosa (p. ej. "Workflow was started") se trata como error: no se guarda nada.
 *
 * Los errores se registran sin el contenido del mensaje del paciente ni el cuerpo de la respuesta.
 */
class ProveedorWebhook implements ProveedorAsistente
{
    public function __construct(
        private string $url,
        private int $segundosEspera,
    ) {}

    public function responder(Paciente $paciente, ConversacionAsistente $conversacion, string $pregunta, Collection $historial): RespuestaAsistente
    {
        // El flujo (un agente con LLM) puede tardar más que el max_execution_time de PHP (30 s por defecto).
        set_time_limit($this->segundosEspera + 15);

        try {
            // Sin reintentos: un POST repetido podría duplicar la ejecución del flujo.
            $respuesta = Http::connectTimeout(5)
                ->timeout($this->segundosEspera)
                ->acceptJson()
                ->post($this->url, [
                    'pregunta' => $pregunta,
                    'conversacion_id' => $conversacion->id,
                    'medicamentos' => $paciente->tratamientos()
                        ->enSeguimiento()
                        ->whereHas('farmaco')
                        ->with('farmaco')
                        ->get()
                        ->map(fn (Tratamiento $t): array => [
                            'nombre' => $t->farmaco->nombre_comercial,
                            'principio_activo' => $t->farmaco->principio_activo,
                        ])
                        ->values()
                        ->all(),
                    'idioma' => app()->getLocale(),
                ])
                ->throw();
        } catch (RequestException $e) {
            // Sin `previous`: el mensaje original incluye el cuerpo de la respuesta.
            throw new AsistenteNoDisponibleException("Webhook del asistente: error HTTP {$e->response->status()} (conversación {$conversacion->id}).");
        } catch (ConnectionException) {
            throw new AsistenteNoDisponibleException("Webhook del asistente: sin conexión o tiempo agotado tras {$this->segundosEspera} s (conversación {$conversacion->id}).");
        }

        return $this->interpretar($respuesta, $conversacion);
    }

    public function esSimulado(): bool
    {
        return false;
    }

    private function interpretar(Response $respuesta, ConversacionAsistente $conversacion): RespuestaAsistente
    {
        $datos = $respuesta->json();

        // n8n puede devolver una lista con un único ítem.
        if (is_array($datos) && array_is_list($datos) && count($datos) === 1 && is_array($datos[0])) {
            $datos = $datos[0];
        }

        // Si falla el modelo (p. ej. sin créditos), n8n responde 200 con un texto genérico y "error": true.
        if (is_array($datos) && ($datos['error'] ?? false) === true) {
            throw new AsistenteNoDisponibleException("Webhook del asistente: el flujo de n8n avisó de un error (conversación {$conversacion->id}).");
        }

        $texto = is_array($datos) ? ($datos['respuesta'] ?? null) : null;

        if (! is_string($texto) || blank(trim($texto)) || ! is_bool($datos['alarma'] ?? null)) {
            throw new AsistenteNoDisponibleException("Webhook del asistente: respuesta con formato inválido (conversación {$conversacion->id}).");
        }

        return new RespuestaAsistente(
            texto: trim($texto),
            fuentes: $this->fuentes($datos['fuentes'] ?? []),
            barreras: $this->barreras($datos['barreras'] ?? []),
            intervencion: $this->textoOpcional($datos['intervencion'] ?? null),
            recomendacionProfesional: $this->textoOpcional($datos['recomendacion_profesional'] ?? null),
            alarma: $datos['alarma'],
        );
    }

    /**
     * Barreras bien formadas (las demás se ignoran sin invalidar la respuesta).
     *
     * @return list<array{dimension: string, subbarrera: string, medicamento: string|null}>
     */
    private function barreras(mixed $barreras): array
    {
        return collect(is_array($barreras) ? $barreras : [])
            ->filter(fn (mixed $b): bool => is_array($b)
                && is_string($b['dimension'] ?? null) && filled(trim($b['dimension']))
                && is_string($b['subbarrera'] ?? null) && filled(trim($b['subbarrera'])))
            ->map(fn (array $b): array => [
                'dimension' => Str::limit(trim($b['dimension']), 60, ''),
                'subbarrera' => Str::limit(trim($b['subbarrera']), 120, ''),
                'medicamento' => $this->textoOpcional($b['medicamento'] ?? null),
            ])
            ->values()
            ->all();
    }

    private function textoOpcional(mixed $valor): ?string
    {
        return is_string($valor) && filled(trim($valor)) ? trim($valor) : null;
    }

    /**
     * @return list<array{documento: string, extracto: string|null}>
     */
    private function fuentes(mixed $fuentes): array
    {
        return collect(is_array($fuentes) ? $fuentes : [])
            ->map(fn (mixed $f): ?array => match (true) {
                is_string($f) && filled($f) => ['documento' => $f, 'extracto' => null],
                is_array($f) && filled($f['documento'] ?? null) => ['documento' => (string) $f['documento'], 'extracto' => isset($f['extracto']) ? (string) $f['extracto'] : null],
                default => null,
            })
            ->filter()
            ->values()
            ->all();
    }
}
