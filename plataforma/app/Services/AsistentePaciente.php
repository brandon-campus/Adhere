<?php

namespace App\Services;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use App\Services\Asistente\ProveedorAsistente;
use App\Services\Asistente\RespuestaAsistente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Conversación del paciente con el asistente (PRD §5.4).
 * - Cada paciente tiene una sola conversación; su id es el que recibe el agente de n8n.
 *   Al abrirla se ven los últimos mensajes y los anteriores se cargan por páginas.
 * - Las señales de alarma por palabras se detectan antes de llamar al proveedor y se responden con
 *   el texto de la configuración. Si el proveedor marca `alarma`, se muestra su respuesta como aviso urgente.
 * - Lo que detecta el asistente (barreras, intervención, recomendación) se guarda para el panel
 *   clínico en la misma transacción y nunca se envía al paciente.
 * - La pregunta solo se guarda junto con su respuesta: si el proveedor falla, no queda
 *   nada a medias y el reintento no duplica mensajes.
 */
class AsistentePaciente
{
    public const ROL_PACIENTE = 'paciente';

    public const ROL_ASISTENTE = 'asistente';

    /**
     * Mensajes que se muestran al abrir la conversación y en cada "Ver mensajes anteriores".
     */
    public const MENSAJES_POR_PAGINA = 30;

    public function __construct(
        private ProveedorAsistente $proveedor,
        private Ajustes $ajustes,
        private RegistroDeteccionesAsistente $detecciones,
    ) {}

    /**
     * La única conversación del paciente; se crea con su primera pregunta.
     */
    public function conversacionDe(Paciente $paciente): ConversacionAsistente
    {
        return $paciente->conversacion()->firstOrCreate();
    }

    /**
     * Una página de mensajes, del más antiguo al más reciente: los últimos o, con `$antesDe`,
     * los inmediatamente anteriores a ese mensaje. `hay_mas` indica si quedan más antiguos.
     *
     * @return array{mensajes: Collection<int, MensajeAsistente>, hay_mas: bool}
     */
    public function pagina(Paciente $paciente, ?int $antesDe = null): array
    {
        $conversacion = $paciente->conversacion;

        if ($conversacion === null) {
            return ['mensajes' => collect(), 'hay_mas' => false];
        }

        $mensajes = $conversacion->mensajes()
            ->when($antesDe !== null, fn (Builder $q): Builder => $q->where('id', '<', $antesDe))
            ->latest('id')
            ->limit(self::MENSAJES_POR_PAGINA + 1)
            ->get();

        return [
            'mensajes' => $mensajes->take(self::MENSAJES_POR_PAGINA)->reverse()->values(),
            'hay_mas' => $mensajes->count() > self::MENSAJES_POR_PAGINA,
        ];
    }

    /**
     * Últimos mensajes de la conversación (contexto para el proveedor), del más antiguo al más reciente.
     *
     * @return Collection<int, MensajeAsistente>
     */
    public function historial(?ConversacionAsistente $conversacion): Collection
    {
        if ($conversacion === null) {
            return collect();
        }

        return $conversacion->mensajes()
            ->latest('id')
            ->limit(config('adhere.asistente.mensajes_historial'))
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Guarda la pregunta y la respuesta (o la derivación a urgencias) en la única conversación del paciente.
     *
     * @return array{0: MensajeAsistente, 1: MensajeAsistente}
     *
     * @throws AsistenteNoDisponibleException
     */
    public function preguntar(Paciente $paciente, string $pregunta): array
    {
        $pregunta = trim($pregunta);
        // Existe antes de llamar al proveedor, para que el agente reciba siempre el mismo id de conversación.
        $conversacion = $this->conversacionDe($paciente);

        if ($this->esAlarma($pregunta)) {
            return $this->guardar($paciente, $conversacion, $pregunta, new RespuestaAsistente($this->mensajeAlarma(), alarma: true));
        }

        $respuesta = $this->proveedor->responder($paciente, $conversacion, $pregunta, $this->historial($conversacion));

        return $this->guardar($paciente, $conversacion, $pregunta, $respuesta, conDetecciones: true);
    }

    public function esSimulado(): bool
    {
        return $this->proveedor->esSimulado();
    }

    /**
     * Texto ante una señal de alarma: el configurado por el superadministrador o el traducido por defecto.
     */
    public function mensajeAlarma(): string
    {
        return filled($texto = $this->ajustes->get('mensaje_alarma'))
            ? (string) $texto
            : __('Lo que describes puede ser una urgencia. Llama ahora al 112, o acude a tu médico o a urgencias. No esperes a la respuesta del asistente.');
    }

    /**
     * Datos del mensaje para la vista y el endpoint JSON.
     *
     * @return array{id: int, rol: string, contenido: string, fuentes: list<array{documento: string, extracto: string|null}>, alarma: bool}
     */
    public static function presentar(MensajeAsistente $mensaje): array
    {
        return [
            'id' => $mensaje->id,
            'rol' => $mensaje->rol,
            'contenido' => $mensaje->contenido,
            'fuentes' => array_values($mensaje->fuentes ?? []),
            'alarma' => $mensaje->derivacion_urgencia,
        ];
    }

    /**
     * Minúsculas, sin tildes ni signos, espacios simples (para comparar textos del paciente).
     */
    public static function normalizar(string $texto): string
    {
        return Str::of($texto)->ascii()->lower()->replaceMatches("/[^a-z0-9' ]+/", ' ')->squish()->toString();
    }

    private function esAlarma(string $pregunta): bool
    {
        $texto = ' '.self::normalizar($pregunta).' ';

        return collect($this->ajustes->get('palabras_alarma'))
            ->map(fn (string $expresion): string => self::normalizar($expresion))
            ->filter()
            ->contains(fn (string $expresion): bool => str_contains($texto, ' '.$expresion.' '));
    }

    /**
     * Guarda pregunta y respuesta y, si la respuesta viene del proveedor, lo que detectó
     * (barreras, intervención, alerta), todo en la misma transacción.
     *
     * @return array{0: MensajeAsistente, 1: MensajeAsistente}
     */
    private function guardar(Paciente $paciente, ConversacionAsistente $conversacion, string $pregunta, RespuestaAsistente $respuesta, bool $conDetecciones = false): array
    {
        return DB::transaction(function () use ($paciente, $conversacion, $pregunta, $respuesta, $conDetecciones): array {
            // La conversación con actividad reciente pasa a ser la primera de la lista.
            $conversacion->touch();

            $mensajes = [
                $conversacion->mensajes()->create(['rol' => self::ROL_PACIENTE, 'contenido' => $pregunta]),
                $conversacion->mensajes()->create([
                    'rol' => self::ROL_ASISTENTE,
                    'contenido' => $respuesta->texto,
                    'fuentes' => $respuesta->fuentes ?: null,
                    'derivacion_urgencia' => $respuesta->alarma,
                ]),
            ];

            if ($conDetecciones) {
                $this->detecciones->registrar($paciente, $mensajes[1], $respuesta);
            }

            return $mensajes;
        });
    }
}
