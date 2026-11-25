<?php

namespace App\Services;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use App\Services\Asistente\ProveedorAsistente;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Conversación del paciente con el asistente (PRD §5.4).
 * - El paciente puede empezar conversaciones nuevas y volver a abrir las anteriores;
 *   al abrir una se cargan sus últimos mensajes. Por defecto se muestra la más reciente.
 * - Las señales de alarma se detectan antes de llamar al proveedor y se responden con el
 *   texto de la configuración, nunca con el del modelo.
 * - La pregunta solo se guarda junto con su respuesta: si el proveedor falla, no queda
 *   nada a medias y el reintento no duplica mensajes.
 */
class AsistentePaciente
{
    public const ROL_PACIENTE = 'paciente';

    public const ROL_ASISTENTE = 'asistente';

    /**
     * Conversaciones anteriores que se ofrecen para volver a abrir.
     */
    public const CONVERSACIONES_LISTADAS = 20;

    public function __construct(
        private ProveedorAsistente $proveedor,
        private Ajustes $ajustes,
    ) {}

    /**
     * Conversación que se muestra: la pedida (si es del paciente) o la más reciente.
     * Puede no existir todavía (paciente que nunca escribió).
     */
    public function conversacionActual(Paciente $paciente, ?int $id = null): ?ConversacionAsistente
    {
        $conversaciones = $paciente->conversaciones();

        return ($id !== null ? $conversaciones->whereKey($id)->first() : null)
            ?? $paciente->conversaciones()->latest('updated_at')->latest('id')->first();
    }

    /**
     * Empieza una conversación vacía. Si la más reciente ya está vacía, se reutiliza.
     * Las anteriores se conservan y se pueden volver a abrir.
     */
    public function nuevaConversacion(Paciente $paciente): ConversacionAsistente
    {
        $ultima = $paciente->conversaciones()->latest('updated_at')->latest('id')->first();

        if ($ultima !== null && ! $ultima->mensajes()->exists()) {
            return $ultima;
        }

        return $paciente->conversaciones()->create();
    }

    /**
     * Conversaciones con mensajes, de la más reciente a la más antigua, con su primera pregunta como título.
     *
     * @return Collection<int, array{id: int, titulo: string, fecha: CarbonInterface}>
     */
    public function conversaciones(Paciente $paciente): Collection
    {
        return $paciente->conversaciones()
            ->whereHas('mensajes')
            ->with(['mensajes' => fn (HasMany $q): HasMany => $q->where('rol', self::ROL_PACIENTE)->oldest('id')->limit(1)])
            ->latest('updated_at')
            ->latest('id')
            ->limit(self::CONVERSACIONES_LISTADAS)
            ->get()
            ->map(fn (ConversacionAsistente $c): array => [
                'id' => $c->id,
                'titulo' => Str::limit($c->mensajes->first()?->contenido ?? __('Conversación'), 70),
                'fecha' => $c->updated_at,
            ]);
    }

    /**
     * Últimos mensajes de la conversación, del más antiguo al más reciente.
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
     * Guarda la pregunta y la respuesta (o la derivación a urgencias) en la conversación indicada
     * o, si no se indica, en la más reciente.
     *
     * @return array{0: MensajeAsistente, 1: MensajeAsistente}
     *
     * @throws AsistenteNoDisponibleException
     */
    public function preguntar(Paciente $paciente, string $pregunta, ?int $conversacionId = null): array
    {
        $pregunta = trim($pregunta);
        // Existe antes de llamar al proveedor, para que el agente reciba siempre el mismo id de conversación.
        $conversacion = $this->conversacionActual($paciente, $conversacionId) ?? $paciente->conversaciones()->create();

        if ($this->esAlarma($pregunta)) {
            return $this->guardar($conversacion, $pregunta, $this->mensajeAlarma(), [], derivacionUrgencia: true);
        }

        $respuesta = $this->proveedor->responder($paciente, $conversacion, $pregunta, $this->historial($conversacion));

        return $this->guardar($conversacion, $pregunta, $respuesta->texto, $respuesta->fuentes);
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
            : __('Lo que describes puede ser una urgencia. Llama ahora al 112 o acude a urgencias. No esperes a la respuesta del asistente.');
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
     * @param  list<array{documento: string, extracto: string|null}>  $fuentes
     * @return array{0: MensajeAsistente, 1: MensajeAsistente}
     */
    private function guardar(ConversacionAsistente $conversacion, string $pregunta, string $respuesta, array $fuentes, bool $derivacionUrgencia = false): array
    {
        return DB::transaction(function () use ($conversacion, $pregunta, $respuesta, $fuentes, $derivacionUrgencia): array {
            // La conversación con actividad reciente pasa a ser la primera de la lista.
            $conversacion->touch();

            return [
                $conversacion->mensajes()->create(['rol' => self::ROL_PACIENTE, 'contenido' => $pregunta]),
                $conversacion->mensajes()->create([
                    'rol' => self::ROL_ASISTENTE,
                    'contenido' => $respuesta,
                    'fuentes' => $fuentes ?: null,
                    'derivacion_urgencia' => $derivacionUrgencia,
                ]),
            ];
        });
    }
}
