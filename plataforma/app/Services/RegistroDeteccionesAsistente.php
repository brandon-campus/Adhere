<?php

namespace App\Services;

use App\Enums\OrigenIntervencion;
use App\Enums\TipoAlerta;
use App\Models\Barrera;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\Asistente\RespuestaAsistente;
use Illuminate\Support\Collection;

/**
 * Guarda lo que el asistente detecta en una respuesta válida, para el panel clínico (nunca para el paciente):
 * - barreras detectadas, vinculadas al tratamiento y al catálogo cuando se puede, con la recomendación;
 * - la intervención de Adhere;
 * - una alerta de urgencia, solo si está activado `adhere.asistente.alerta_urgencia` [A CONFIRMAR].
 * El abandono de la medicación no genera alerta (decisión de la clienta): queda solo como barrera.
 * No guarda la frase del paciente. Se llama dentro de la transacción que guarda los mensajes.
 */
class RegistroDeteccionesAsistente
{
    public function registrar(Paciente $paciente, MensajeAsistente $mensaje, RespuestaAsistente $respuesta): void
    {
        $tratamientos = $paciente->tratamientos()->where('activo', true)->whereHas('farmaco')->with('farmaco')->get();
        $catalogo = null;

        foreach ($respuesta->barreras as $barrera) {
            $catalogo ??= Barrera::query()->where('activa', true)->orderBy('orden')->get();

            $paciente->barrerasDetectadas()->create([
                'mensaje_asistente_id' => $mensaje->id,
                'tratamiento_id' => $this->tratamiento($barrera['medicamento'], $tratamientos)?->id,
                'barrera_id' => $this->barreraDelCatalogo($barrera['subbarrera'], $catalogo)?->id,
                'dimension' => $barrera['dimension'],
                'subbarrera' => $barrera['subbarrera'],
                'recomendacion' => $respuesta->recomendacionProfesional,
            ]);
        }

        if ($respuesta->intervencion !== null) {
            // Sin barreras, el medicamento de la intervención solo se conoce si el paciente tiene uno.
            $medicamento = $respuesta->barreras[0]['medicamento'] ?? null;

            $paciente->intervenciones()->create([
                'origen' => OrigenIntervencion::Asistente,
                'tratamiento_id' => $this->tratamiento($medicamento, $tratamientos)?->id,
                'fecha' => today(),
                'texto' => $respuesta->intervencion,
            ]);
        }

        if ($respuesta->alarma && config('adhere.asistente.alerta_urgencia')) {
            $paciente->alertas()->firstOrCreate(
                ['clave' => "urgencia:{$mensaje->id}"],
                ['tipo' => TipoAlerta::Urgencia, 'detalle' => ['origen' => 'asistente']],
            );
        }
    }

    /**
     * Tratamiento activo cuyo fármaco coincide con el medicamento indicado (nombre comercial o principio activo,
     * sin mayúsculas ni acentos). Sin medicamento y con un único tratamiento activo, ese.
     *
     * @param  Collection<int, Tratamiento>  $tratamientos
     */
    public function tratamiento(?string $medicamento, Collection $tratamientos): ?Tratamiento
    {
        if ($medicamento === null) {
            return $tratamientos->count() === 1 ? $tratamientos->first() : null;
        }

        $buscado = AsistentePaciente::normalizar($medicamento);

        if ($buscado === '') {
            return null;
        }

        return $tratamientos->first(fn (Tratamiento $t): bool => collect([$t->farmaco->nombre_comercial, $t->farmaco->principio_activo])
            ->filter()
            ->map(fn (string $nombre): string => AsistentePaciente::normalizar($nombre))
            ->contains(fn (string $nombre): bool => $nombre === $buscado || str_contains($buscado, $nombre)));
    }

    /**
     * Barrera del catálogo que corresponde a la subbarrera del asistente: por su código ("1.6 Olvido…"), o por
     * su nombre clínico (entero o una de sus partes: "Olvido simple / Despiste puntual"), texto o slug, normalizados.
     *
     * @param  Collection<int, Barrera>  $catalogo
     */
    private function barreraDelCatalogo(string $subbarrera, Collection $catalogo): ?Barrera
    {
        if (preg_match('/^\s*(\d\.\d)(?!\d)/', $subbarrera, $codigo) === 1) {
            $porCodigo = $catalogo->firstWhere('codigo', $codigo[1]);

            if ($porCodigo !== null) {
                return $porCodigo;
            }
        }

        $buscada = AsistentePaciente::normalizar($subbarrera);

        return $catalogo->first(fn (Barrera $b): bool => collect([
            $b->nombre,
            ...explode('/', (string) $b->nombre),
            $b->getTranslation('texto', 'es', false),
            str_replace(['-', '_'], ' ', $b->slug),
        ])
            ->map(fn (?string $nombre): string => AsistentePaciente::normalizar((string) $nombre))
            ->filter()
            ->contains($buscada));
    }
}
