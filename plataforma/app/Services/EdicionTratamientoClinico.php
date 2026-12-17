<?php

namespace App\Services;

use App\Enums\FormaFarmaceutica;
use App\Models\AuditoriaAcceso;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Tratamiento;
use App\Models\User;
use App\Support\Momentos;
use App\Support\ResumenPauta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * El profesional edita el tratamiento de un paciente ya registrado (pedido de la clienta, 27/11):
 * añade medicamentos, cambia la dosis, la forma, la marca, la pauta (Mañana · Tarde · Noche), la unidad, los días o la
 * duración, y suspende medicamentos.
 * - Nunca se borra nada: el historial de tomas se conserva y solo se regeneran las tomas futuras pendientes.
 * - Lo añadido (o un momento nuevo) queda con las horas por confirmar: el paciente las elige en su app.
 * - Cada guardado con cambios queda en la auditoría: quién, cuándo y qué cambió.
 */
class EdicionTratamientoClinico
{
    public const ACCION_AUDITORIA = 'editar_tratamiento';

    public function __construct(private PlanTratamientos $plan) {}

    /**
     * Medicamentos en curso del paciente, con su pauta vigente.
     *
     * @return Collection<int, Tratamiento>
     */
    public function enCurso(Paciente $paciente): Collection
    {
        return $paciente->tratamientos()
            ->where('activo', true)
            ->whereHas('pautas')
            ->with(['farmaco', 'pautaVigente'])
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<array<string, mixed>>  $filas  Lo que envía el formulario: con `tratamiento_id` los existentes, sin él los nuevos.
     * @return array{anadidos: list<string>, modificados: list<array{medicamento: string, antes: string, despues: string}>, suspendidos: list<string>}
     */
    public function guardar(Paciente $paciente, User $profesional, array $filas, ?string $ip = null): array
    {
        return DB::transaction(function () use ($paciente, $profesional, $filas, $ip): array {
            $enCurso = $this->enCurso($paciente)->keyBy('id');
            $cambios = ['anadidos' => [], 'modificados' => [], 'suspendidos' => []];
            $enviados = [];

            foreach ($filas as $fila) {
                $tratamiento = filled($fila['tratamiento_id'] ?? null) ? $enCurso->get((int) $fila['tratamiento_id']) : null;

                if ($tratamiento === null) {
                    $nuevo = $this->plan->crear($paciente, [...$fila, 'horas_por_confirmar' => true]);
                    $cambios['anadidos'][] = $nuevo->farmaco->nombre_comercial;

                    continue;
                }

                $enviados[] = $tratamiento->id;
                $modificado = $this->aplicarCambios($tratamiento, $fila);

                if ($modificado !== null) {
                    $cambios['modificados'][] = $modificado;
                }
            }

            foreach ($enCurso->except($enviados) as $tratamiento) {
                $this->plan->retirar($tratamiento);
                $cambios['suspendidos'][] = $tratamiento->farmaco->nombre_comercial;
            }

            if (array_filter($cambios) !== []) {
                AuditoriaAcceso::query()->create([
                    'user_id' => $profesional->id,
                    'paciente_id' => $paciente->id,
                    'accion' => self::ACCION_AUDITORIA,
                    'detalle' => $cambios,
                    'ip' => $ip,
                ]);
            }

            return $cambios;
        });
    }

    /**
     * Ficha del paciente: añade un medicamento (el paciente elegirá la hora de cada momento).
     *
     * @param  array<string, mixed>  $fila
     */
    public function anadir(Paciente $paciente, User $profesional, array $fila, ?string $ip = null): Tratamiento
    {
        return DB::transaction(function () use ($paciente, $profesional, $fila, $ip): Tratamiento {
            $nuevo = $this->plan->crear($paciente, [...$fila, 'horas_por_confirmar' => true]);
            $this->auditar($paciente, $profesional, ['anadidos' => [$nuevo->farmaco->nombre_comercial]], $ip);

            return $nuevo;
        });
    }

    /**
     * Ficha del paciente: cambia la pauta o los datos (dosis, forma, marca) de un medicamento en curso. Devuelve si había cambios.
     *
     * @param  array<string, mixed>  $fila
     */
    public function modificar(Tratamiento $tratamiento, User $profesional, array $fila, ?string $ip = null): bool
    {
        return DB::transaction(function () use ($tratamiento, $profesional, $fila, $ip): bool {
            $modificado = $this->aplicarCambios($tratamiento, $fila);

            if ($modificado === null) {
                return false;
            }

            $this->auditar($tratamiento->paciente, $profesional, ['modificados' => [$modificado]], $ip);

            return true;
        });
    }

    /**
     * Ficha del paciente: "Eliminar" suspende el medicamento; su historial de tomas se conserva.
     */
    public function suspender(Tratamiento $tratamiento, User $profesional, ?string $ip = null): void
    {
        DB::transaction(function () use ($tratamiento, $profesional, $ip): void {
            $this->plan->retirar($tratamiento);
            $this->auditar($tratamiento->paciente, $profesional, ['suspendidos' => [$tratamiento->farmaco->nombre_comercial]], $ip);
        });
    }

    /**
     * Ficha del paciente: "Seguimiento en la app" encendido o apagado.
     */
    public function cambiarSeguimiento(Tratamiento $tratamiento, User $profesional, bool $seguimiento, ?string $ip = null): void
    {
        if ($tratamiento->seguimiento_app === $seguimiento) {
            return;
        }

        DB::transaction(function () use ($tratamiento, $profesional, $seguimiento, $ip): void {
            $this->plan->cambiarSeguimiento($tratamiento, $seguimiento);
            $this->auditar($tratamiento->paciente, $profesional, ['seguimiento' => [[
                'medicamento' => $tratamiento->farmaco->nombre_comercial,
                'seguimiento_app' => $seguimiento,
            ]]], $ip);
        });
    }

    /**
     * Deja constancia de quién cambió qué y cuándo.
     *
     * @param  array<string, list<mixed>>  $detalle
     */
    private function auditar(Paciente $paciente, User $profesional, array $detalle, ?string $ip): void
    {
        AuditoriaAcceso::query()->create([
            'user_id' => $profesional->id,
            'paciente_id' => $paciente->id,
            'accion' => self::ACCION_AUDITORIA,
            'detalle' => [...['anadidos' => [], 'modificados' => [], 'suspendidos' => []], ...$detalle],
            'ip' => $ip,
        ]);
    }

    /**
     * Guarda lo que cambió en un medicamento en curso. La pauta (y sus tomas futuras) solo se regenera si cambió la
     * pauta: corregir la dosis, la forma o la marca no toca las tomas. Null si no había cambios.
     *
     * @param  array<string, mixed>  $fila
     * @return array{medicamento: string, antes: string, despues: string}|null
     */
    private function aplicarCambios(Tratamiento $tratamiento, array $fila): ?array
    {
        $pautaAntes = $this->comparable($tratamiento, $tratamiento->pautaVigente);
        $pautaDespues = $this->comparable($tratamiento, null, $fila);
        $datosAntes = $this->datosDelFarmaco($tratamiento);
        // Solo cuentan los campos que envía el formulario.
        $datosDespues = [...$datosAntes, ...array_map(
            fn (mixed $valor): ?string => filled($valor) ? trim((string) $valor) : null,
            array_intersect_key($fila, $datosAntes),
        )];
        // La dosis se cambia, pero no se borra.
        $datosDespues['concentracion'] ??= $datosAntes['concentracion'];
        $cambianDatos = $datosAntes !== $datosDespues;

        if ($pautaAntes == $pautaDespues && ! $cambianDatos) {
            return null;
        }

        if ($cambianDatos) {
            $tratamiento->update($datosDespues);
        }

        if ($pautaAntes != $pautaDespues) {
            $this->plan->cambiarPautaPorProfesional($tratamiento, $fila);
        }

        return [
            'medicamento' => $tratamiento->farmaco->nombre_comercial,
            'antes' => $this->resumen($cambianDatos ? $datosAntes : [], $pautaAntes),
            'despues' => $this->resumen($cambianDatos ? $datosDespues : [], $pautaDespues),
        ];
    }

    /**
     * @return array{concentracion: string|null, forma_farmaceutica: string|null, nombre_comercial: string|null}
     */
    private function datosDelFarmaco(Tratamiento $tratamiento): array
    {
        return [
            'concentracion' => $tratamiento->concentracionVigente(),
            'forma_farmaceutica' => $tratamiento->forma_farmaceutica?->value,
            'nombre_comercial' => $tratamiento->nombre_comercial,
        ];
    }

    /**
     * @param  array{concentracion?: string|null, forma_farmaceutica?: string|null, nombre_comercial?: string|null}  $datos
     * @param  array<string, mixed>  $pauta
     */
    private function resumen(array $datos, array $pauta): string
    {
        return collect([
            $datos['concentracion'] ?? null,
            FormaFarmaceutica::tryFrom($datos['forma_farmaceutica'] ?? '')?->etiqueta(),
            $datos['nombre_comercial'] ?? null,
            ResumenPauta::texto($pauta),
        ])->filter()->join(' · ');
    }

    /**
     * Lo que puede cambiar el profesional, en forma canónica: unidades por momento, unidad, días y duración.
     * Las horas no cuentan: las elige el paciente.
     *
     * @param  array<string, mixed>|null  $fila
     * @return array{a_demanda: bool, momentos: array{manana: float, tarde: float, noche: float}, unidad: string, dias: list<int>, duracion_unidad: string, duracion_valor: int|null}
     */
    private function comparable(Tratamiento $tratamiento, ?Pauta $pauta, ?array $fila = null): array
    {
        if ($fila !== null) {
            $normalizado = TratamientoIndicado::normalizar($fila);
        } else {
            $pauta?->setRelation('tratamiento', $tratamiento);
            $normalizado = TratamientoIndicado::normalizar([
                'a_demanda' => (bool) $pauta?->a_demanda,
                'momentos' => $pauta?->cantidadesPorMomento(),
                'unidad' => $tratamiento->unidad,
                'dias' => $pauta?->dias,
                'duracion_unidad' => $pauta?->duracion_unidad ?? 'indefinido',
                'duracion_valor' => $pauta?->duracion_valor,
            ]);
        }

        return [
            'a_demanda' => $normalizado['a_demanda'],
            'momentos' => $normalizado['momentos'] ?? Momentos::normalizar([]),
            'unidad' => $normalizado['unidad'],
            'dias' => $normalizado['dias'],
            'duracion_unidad' => $normalizado['duracion_unidad'],
            'duracion_valor' => $normalizado['duracion_valor'],
        ];
    }
}
