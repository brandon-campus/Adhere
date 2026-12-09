<?php

namespace App\Services\Asistente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\ConversacionAsistente;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\AsistentePaciente;
use Illuminate\Support\Collection;

/**
 * Proveedor simulado (driver "mock") para el prototipo: no usa ningún modelo de IA.
 * Reconoce el medicamento y el tipo de pregunta (es/ca/en) y responde con la ficha
 * revisada del fármaco, citándola como fuente. Para probar el estado de error,
 * basta con escribir "simular error". Si el paciente habla de olvidos, devuelve además una barrera
 * "Olvido" de demostración (como haría el agente real), para enseñar el informe del panel clínico.
 */
class ProveedorSimulado implements ProveedorAsistente
{
    /**
     * Tipo de pregunta → campo de la ficha del fármaco. El orden importa: gana la primera coincidencia.
     *
     * @var array<string, string>
     */
    private const PREGUNTAS = [
        'dosis_olvidada' => '/olvid|oblid|forg[eo]t|missed/',
        'si_no_lo_tomo' => "/si no (la |lo )?tomo|no (la |lo )?tomo|si no (la |el )?prenc|no (la |el )?prenc|don'?t take|do not take|skip/",
        'efectos_secundarios' => '/efecto|efecte|side effect/',
        'como_se_administra' => '/como se toma|como (la |lo )?tomo|como tomar|com es pren|com (la |el )?prenc|how (do i|to|should i) take|how is .* taken/',
        'para_que_sirve' => '/para que sirve|per a que serveix|per que serveix|what is .* for|used for/',
    ];

    /**
     * Pausa breve para que el prototipo muestre el estado "escribiendo".
     */
    private const MICROSEGUNDOS_PAUSA = 600_000;

    public function responder(Paciente $paciente, ConversacionAsistente $conversacion, string $pregunta, Collection $historial): RespuestaAsistente
    {
        $texto = AsistentePaciente::normalizar($pregunta);

        if (str_contains($texto, 'simular error')) {
            throw new AsistenteNoDisponibleException('Error simulado a petición del paciente.');
        }

        if (! app()->runningUnitTests()) {
            usleep(self::MICROSEGUNDOS_PAUSA);
        }

        $tratamientos = $paciente->tratamientos()
            ->enSeguimiento()
            ->whereHas('farmaco')
            ->with('farmaco')
            ->get();

        $mencionado = $this->medicamentoMencionado($texto, $tratamientos);
        $tipo = $this->tipoDePregunta($texto);

        if ($mencionado === null && $tipo === null && $tratamientos->isNotEmpty()) {
            return new RespuestaAsistente(__('Puedo contarte para qué sirve tu medicación, cómo se toma, qué pasa si no la tomas o sus efectos secundarios. Toca una de las sugerencias o escríbeme tu pregunta.'));
        }

        $tratamiento = $mencionado ?? ($tratamientos->count() === 1 ? $tratamientos->first() : null);

        if ($tratamiento === null) {
            return new RespuestaAsistente($tratamientos->isEmpty()
                ? __('En esta demostración solo puedo responder sobre tus medicamentos, y todavía no tienes ninguno activo. Consulta tus dudas con tu médico o farmacéutico.')
                : __('En esta demostración respondo sobre tus medicamentos (:lista). Dime de cuál quieres saber algo o toca una de las sugerencias.', [
                    'lista' => $tratamientos->map(fn (Tratamiento $t): string => $t->farmaco->nombre_comercial)->join(', '),
                ]));
        }

        $respuesta = $this->respuestaSobre($tratamiento, $tipo);

        if ($tipo !== 'dosis_olvidada') {
            return $respuesta;
        }

        // Simula la detección de barreras del agente real, para poder enseñar el informe del panel clínico.
        return new RespuestaAsistente(
            texto: $respuesta->texto,
            fuentes: $respuesta->fuentes,
            barreras: [['dimension' => 'Paciente', 'subbarrera' => 'Olvido', 'medicamento' => $tratamiento->farmaco->nombre_comercial]],
            intervencion: __('[DEMO] Recordatorio sobre la importancia de no saltarse tomas y uso de las alarmas de la app.'),
            recomendacionProfesional: __('[DEMO] Valorar asociar la toma a una rutina diaria y revisar los horarios de las alarmas con el paciente.'),
        );
    }

    public function esSimulado(): bool
    {
        return true;
    }

    private function respuestaSobre(Tratamiento $tratamiento, ?string $campo): RespuestaAsistente
    {
        $farmaco = $tratamiento->farmaco;
        $nombre = $farmaco->nombre_comercial;
        $sinInformacion = new RespuestaAsistente(__('Todavía no tengo información revisada sobre esto para :medicamento. Consúltalo con tu médico o farmacéutico.', ['medicamento' => $nombre]));

        if ($farmaco->pendiente_revision) {
            return $sinInformacion;
        }

        $campo ??= 'para_que_sirve';
        $contenido = $farmaco->{$campo};

        if (blank($contenido)) {
            return $sinInformacion;
        }

        $texto = $campo === 'para_que_sirve' ? $contenido.' '.__('También puedes preguntarme cómo se toma, qué pasa si no la tomas o sus efectos secundarios.') : $contenido;

        return new RespuestaAsistente($texto, [[
            'documento' => $farmaco->fuente ?: __('Ficha del medicamento :medicamento', ['medicamento' => $nombre]),
            'extracto' => collect([
                $this->tituloDeSeccion($campo),
                $farmaco->revisado_at ? __('Información revisada el :fecha', ['fecha' => $farmaco->revisado_at->format('d/m/Y')]) : null,
            ])->filter()->join(' · '),
        ]]);
    }

    /**
     * @param  Collection<int, Tratamiento>  $tratamientos
     */
    private function medicamentoMencionado(string $texto, Collection $tratamientos): ?Tratamiento
    {
        return $tratamientos->first(function (Tratamiento $t) use ($texto): bool {
            return collect([$t->farmaco->nombre_comercial, $t->farmaco->principio_activo])
                ->filter()
                ->contains(fn (string $nombre): bool => str_contains($texto, AsistentePaciente::normalizar($nombre)));
        });
    }

    private function tipoDePregunta(string $texto): ?string
    {
        foreach (self::PREGUNTAS as $campo => $patron) {
            if (preg_match($patron, $texto) === 1) {
                return $campo;
            }
        }

        return null;
    }

    private function tituloDeSeccion(string $campo): string
    {
        return match ($campo) {
            'para_que_sirve' => __('¿Para qué sirve?'),
            'si_no_lo_tomo' => __('Qué ocurre si no lo tomo'),
            'como_se_administra' => __('Cómo se administra'),
            'efectos_secundarios' => __('Efectos secundarios'),
            'dosis_olvidada' => __('Si olvidas una dosis'),
            default => '',
        };
    }
}
