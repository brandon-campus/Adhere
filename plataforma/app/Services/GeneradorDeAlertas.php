<?php

namespace App\Services;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Alertas críticas del panel clínico (PRD §5.9):
 * - adherencia baja en algún medicamento;
 * - N días sin registrar ninguna toma;
 * - medicación agotada en el inventario.
 *
 * Cada alerta tiene una clave por paciente: si la condición desaparece, la alerta se borra;
 * si persiste, se conserva (revisada o no) sin duplicarse.
 */
class GeneradorDeAlertas
{
    public function __construct(private AdherenciaService $adherencia, private Ajustes $ajustes) {}

    /**
     * Recalcula las alertas de todos los pacientes activos.
     *
     * @return array{creadas: int, eliminadas: int}
     */
    public function sincronizar(): array
    {
        $creadas = 0;
        $eliminadas = 0;
        [$desde, $hasta] = $this->adherencia->periodoActual();
        $diasSinRegistro = $this->ajustes->entero('dias_sin_registro_alerta');

        Paciente::query()
            ->where('estado', EstadoPaciente::Activo)
            ->with(['tratamientos' => fn (HasMany $q): HasMany => $q->where('activo', true)->with('farmaco')])
            ->withMax(['tomas as ultimo_registro' => fn (Builder $q): Builder => $q->whereIn('estado', [EstadoToma::Tomada, EstadoToma::NoTomada])], 'registrada_en')
            ->chunkById(100, function ($pacientes) use ($desde, $hasta, $diasSinRegistro, &$creadas, &$eliminadas): void {
                $resumen = $this->adherencia->porTratamiento($pacientes->flatMap->tratamientos->pluck('id'), $desde, $hasta);

                foreach ($pacientes as $paciente) {
                    $vigentes = $this->condiciones($paciente, $resumen, $diasSinRegistro);

                    $eliminadas += $paciente->alertas()->whereIn('tipo', TipoAlerta::calculadas())->whereNotIn('clave', array_keys($vigentes))->delete();

                    foreach ($vigentes as $clave => [$tipo, $detalle]) {
                        $alerta = $paciente->alertas()->firstOrNew(['clave' => $clave]);
                        $creadas += $alerta->exists ? 0 : 1;
                        $alerta->fill(['tipo' => $tipo, 'detalle' => $detalle])->save();
                    }
                }
            });

        return ['creadas' => $creadas, 'eliminadas' => $eliminadas];
    }

    /**
     * Condiciones de alerta vigentes para un paciente, por clave.
     *
     * @param  array<int, array{porcentaje: int|null, nivel: NivelAdherencia}>  $resumen
     * @return array<string, array{0: TipoAlerta, 1: array<string, mixed>}>
     */
    private function condiciones(Paciente $paciente, array $resumen, int $diasSinRegistro): array
    {
        $condiciones = [];

        $criticos = $paciente->tratamientos
            ->filter(fn (Tratamiento $t): bool => $resumen[$t->id]['nivel'] === NivelAdherencia::Critica)
            ->map(fn (Tratamiento $t): array => ['medicamento' => $t->farmaco->nombre_comercial, 'porcentaje' => $resumen[$t->id]['porcentaje']])
            ->values();

        if ($criticos->isNotEmpty()) {
            $condiciones['critica'] = [TipoAlerta::Critica, ['medicamentos' => $criticos->all()]];
        }

        $referencia = $paciente->ultimo_registro ?? $paciente->vinculado_at;

        if ($referencia !== null && now()->diffInDays($referencia, true) >= $diasSinRegistro) {
            $condiciones['sin_registro'] = [TipoAlerta::SinRegistro, ['dias' => (int) floor(now()->diffInDays($referencia, true))]];
        }

        foreach ($paciente->tratamientos->filter(fn (Tratamiento $t): bool => $t->inventario === 0) as $tratamiento) {
            $condiciones['inventario-'.$tratamiento->id] = [TipoAlerta::Inventario, ['medicamento' => $tratamiento->farmaco->nombre_comercial]];
        }

        return $condiciones;
    }
}
