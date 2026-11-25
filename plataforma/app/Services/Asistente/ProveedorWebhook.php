<?php

namespace App\Services\Asistente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/**
 * Proveedor externo por webhook (driver "webhook", p. ej. un flujo de n8n).
 * Envía la pregunta por POST y espera la respuesta en la misma petición.
 *
 * Datos enviados (nunca el nombre del paciente, que no existe en el servidor):
 * pregunta, idioma, código seudónimo del paciente, id de conversación (siempre presente, también en el
 * primer mensaje; sirve como clave de memoria del agente), medicamentos activos e historial reciente.
 *
 * Respuesta aceptada: JSON con el texto en `respuesta`, `output`, `text`, `message` o `mensaje`
 * (también dentro de una lista, como devuelve n8n por defecto), o texto plano.
 * Opcional: `fuentes` como lista de textos o de objetos {documento, extracto}.
 */
class ProveedorWebhook implements ProveedorAsistente
{
    /**
     * @var list<string>
     */
    private const CAMPOS_TEXTO = ['respuesta', 'output', 'text', 'message', 'mensaje'];

    public function __construct(
        private string $url,
        private int $segundosEspera,
    ) {}

    public function responder(Paciente $paciente, ConversacionAsistente $conversacion, string $pregunta, Collection $historial): RespuestaAsistente
    {
        // El flujo (p. ej. un agente con LLM) puede tardar más que el max_execution_time de PHP (30 s por defecto).
        set_time_limit($this->segundosEspera + 15);

        try {
            // Sin reintentos: un POST repetido podría duplicar la ejecución del flujo.
            $respuesta = Http::connectTimeout(5)
                ->timeout($this->segundosEspera)
                ->acceptJson()
                ->post($this->url, [
                    'pregunta' => $pregunta,
                    'idioma' => app()->getLocale(),
                    'paciente' => $paciente->codigo,
                    'conversacion_id' => $conversacion->id,
                    'medicamentos' => $paciente->tratamientos()
                        ->where('activo', true)
                        ->whereHas('farmaco')
                        ->with('farmaco')
                        ->get()
                        ->map(fn (Tratamiento $t): array => [
                            'nombre' => $t->farmaco->nombre_comercial,
                            'principio_activo' => $t->farmaco->principio_activo,
                        ])
                        ->values()
                        ->all(),
                    'historial' => $historial
                        ->map(fn (MensajeAsistente $m): array => ['rol' => $m->rol, 'contenido' => $m->contenido])
                        ->values()
                        ->all(),
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new AsistenteNoDisponibleException('El webhook del asistente no respondió: '.$e->getMessage(), previous: $e);
        }

        return $this->interpretar($respuesta);
    }

    public function esSimulado(): bool
    {
        return false;
    }

    private function interpretar(Response $respuesta): RespuestaAsistente
    {
        $datos = $respuesta->json();

        if (! is_array($datos)) {
            $texto = trim($respuesta->body());

            return filled($texto) ? new RespuestaAsistente($texto) : throw new AsistenteNoDisponibleException('El webhook del asistente devolvió una respuesta vacía.');
        }

        // n8n devuelve a menudo una lista de ítems: se usa el primero.
        if (array_is_list($datos) && is_array($datos[0] ?? null)) {
            $datos = $datos[0];
        }

        $texto = collect(self::CAMPOS_TEXTO)
            ->map(fn (string $campo): mixed => $datos[$campo] ?? null)
            ->first(fn (mixed $valor): bool => is_string($valor) && filled(trim($valor)));

        if ($texto === null) {
            throw new AsistenteNoDisponibleException('El webhook del asistente no devolvió texto en ninguno de los campos esperados.');
        }

        return new RespuestaAsistente(trim($texto), $this->fuentes($datos['fuentes'] ?? []));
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
