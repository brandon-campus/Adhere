<?php

namespace App\Services;

use App\Enums\DimensionOms;
use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;
use App\Models\User;
use App\Support\Momentos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Datos del panel clínico: listado "Pacientes activos" y ficha del paciente.
 */
class ResumenClinico
{
    /**
     * Días hacia atrás para la barrera detectada y el resumen por dimensión OMS.
     */
    public const DIAS_BARRERAS = 90;

    public function __construct(private AdherenciaService $adherencia, private Ajustes $ajustes) {}

    /**
     * Pacientes visibles para el profesional (activos y pendientes de vincular), con su semáforo por medicamento.
     * Número de consultas constante, independiente del número de pacientes.
     *
     * @return Collection<int, array{paciente: Paciente, medicamentos: Collection<int, array{tratamiento: Tratamiento, porcentaje: int|null, nivel: NivelAdherencia}>, estado: NivelAdherencia, tendencia: string, fase: 'pendiente'|'implantacion'|'cumplimiento', revisado_hoy: bool}>
     */
    public function listado(User $profesional): Collection
    {
        $pacientes = Paciente::query()
            ->visiblesPara($profesional)
            ->whereIn('estado', [EstadoPaciente::Activo, EstadoPaciente::Pendiente])
            ->with([
                'enfermedades',
                'tratamientos' => fn (HasMany $q): HasMany => $q->where('activo', true)->with(['farmaco', 'pautaVigente', 'pautas:id,tratamiento_id,inicio']),
            ])
            ->withExists(['intervenciones as revisado_hoy' => fn (Builder $q): Builder => $q
                ->where('user_id', $profesional->id)
                ->whereDate('fecha', today())])
            ->orderBy('codigo')
            ->get();

        $ids = $pacientes->flatMap->tratamientos->pluck('id');
        [$desde, $hasta] = $this->adherencia->periodoActual();
        [$desdeAnterior, $hastaAnterior] = $this->adherencia->periodoAnterior();
        $actual = $this->adherencia->porTratamiento($ids, $desde, $hasta);
        $anterior = $this->adherencia->porTratamiento($ids, $desdeAnterior, $hastaAnterior);

        return $pacientes->map(function (Paciente $paciente) use ($actual, $anterior): array {
            $medicamentos = $paciente->tratamientos->map(fn (Tratamiento $tratamiento): array => [
                'tratamiento' => $tratamiento,
                'porcentaje' => $actual[$tratamiento->id]['porcentaje'],
                'nivel' => $actual[$tratamiento->id]['nivel'],
            ]);

            return [
                'paciente' => $paciente,
                'medicamentos' => $medicamentos,
                'estado' => $this->adherencia->estadoPaciente($medicamentos->pluck('nivel')),
                'tendencia' => $this->adherencia->tendencia($this->global($paciente, $actual), $this->global($paciente, $anterior)),
                // Si algún medicamento está en su fase inicial, el paciente está en implantación.
                'fase' => $paciente->estado === EstadoPaciente::Pendiente ? 'pendiente' : ($paciente->tratamientos->contains(fn (Tratamiento $t): bool => $this->enIniciacion($t)) ? 'implantacion' : 'cumplimiento'),
                'revisado_hoy' => (bool) $paciente->revisado_hoy,
            ];
        })->sortByDesc(fn (array $fila): int => $fila['estado']->gravedad())->values();
    }

    /**
     * Datos de la ficha del paciente.
     *
     * @return array{medicamentos: Collection<int, array<string, mixed>>, evolucion: array<int, list<array{etiqueta: string, porcentaje: int|null, nivel: NivelAdherencia, actual: bool}>>, sugerencias: Collection<int, array{medicamento: string, texto: string}>, dimensiones: Collection<int, array{dimension: DimensionOms, total: int}>, mes: string}
     */
    public function ficha(Paciente $paciente): array
    {
        $paciente->load([
            'enfermedades',
            'tratamientos' => fn (HasMany $q): HasMany => $q->where('activo', true)->with(['farmaco', 'pautaVigente', 'pautas:id,tratamiento_id,inicio'])->orderBy('id'),
        ]);
        $tratamientos = $paciente->tratamientos;
        $ids = $tratamientos->pluck('id');

        [$desde, $hasta] = $this->adherencia->periodoActual();
        $actual = $this->adherencia->porTratamiento($ids, $desde, $hasta);
        $esteMes = $this->adherencia->porTratamiento($ids, now()->startOfMonth(), now());
        $barreras = $this->barreras($ids);
        // En el periodo de adherencia, aparte (no cuentan): tomas extra (otra toma de un momento ya tomado)
        // y usos de los medicamentos a demanda.
        $fueraDePauta = Toma::query()
            ->whereIn('tratamiento_id', $ids)
            ->where(fn (Builder $q): Builder => $q->where('extra', true)->orWhere('a_demanda', true))
            ->where('estado', EstadoToma::Tomada)
            ->whereBetween('programada_para', [$desde, now()])
            ->selectRaw('tratamiento_id, SUM(extra) AS extras, SUM(a_demanda) AS usos')
            ->groupBy('tratamiento_id')
            ->get()
            ->keyBy('tratamiento_id');

        $medicamentos = $tratamientos->map(fn (Tratamiento $t): array => [
            'tratamiento' => $t,
            'porcentaje' => $actual[$t->id]['porcentaje'],
            'nivel' => $actual[$t->id]['nivel'],
            'mes_porcentaje' => $esteMes[$t->id]['porcentaje'],
            'mes_nivel' => $esteMes[$t->id]['nivel'],
            'inicio' => $this->inicio($t),
            'iniciacion' => $this->enIniciacion($t),
            'pauta' => $this->pautaAbreviada($t),
            'extras' => (int) ($fueraDePauta[$t->id]->extras ?? 0),
            'a_demanda' => (bool) $t->pautaVigente?->a_demanda,
            'usos' => (int) ($fueraDePauta[$t->id]->usos ?? 0),
            'barrera' => $barreras->where('tratamiento_id', $t->id)->countBy('barrera_id')->sortDesc()->keys()
                ->map(fn ($id) => $barreras->firstWhere('barrera_id', $id)?->barrera)->first(),
        ]);

        return [
            'medicamentos' => $medicamentos,
            'evolucion' => $this->evolucion($ids),
            'sugerencias' => $medicamentos
                ->filter(fn (array $m): bool => filled($m['barrera']?->sugerencia_medico))
                ->map(fn (array $m): array => ['medicamento' => $m['tratamiento']->farmaco->nombre_comercial, 'texto' => $m['barrera']->sugerencia_medico])
                ->values(),
            'dimensiones' => collect(DimensionOms::cases())->map(fn (DimensionOms $d): array => [
                'dimension' => $d,
                'total' => $barreras->filter(fn (TomaBarrera $r): bool => $r->barrera?->dimension_oms === $d)->count(),
            ]),
            'mes' => now()->translatedFormat('F'),
        ];
    }

    /**
     * Adherencia mensual de los últimos 6 meses, por tratamiento.
     *
     * @param  Collection<int, int>  $ids
     * @return array<int, list<array{etiqueta: string, porcentaje: int|null, nivel: NivelAdherencia, actual: bool}>>
     */
    private function evolucion(Collection $ids): array
    {
        // 12 meses: la ficha deja elegir 3, 6 o 12.
        $meses = collect(range(11, 0))->map(function (int $hace) use ($ids): array {
            $desde = now()->startOfMonth()->subMonthsNoOverflow($hace);

            return [
                'etiqueta' => rtrim($desde->translatedFormat('M'), '.'),
                'actual' => $hace === 0,
                'datos' => $this->adherencia->porTratamiento($ids, $desde, $hace === 0 ? now() : $desde->copy()->endOfMonth()),
            ];
        });

        return $ids->mapWithKeys(fn (int $id): array => [
            $id => $meses->map(fn (array $mes): array => [
                'etiqueta' => $mes['etiqueta'],
                'porcentaje' => $mes['datos'][$id]['porcentaje'],
                'nivel' => $mes['datos'][$id]['nivel'],
                'actual' => $mes['actual'],
            ])->all(),
        ])->all();
    }

    /**
     * Barreras reportadas en los últimos días para estos tratamientos (con el tratamiento al que pertenecen).
     *
     * @param  Collection<int, int>  $ids
     * @return Collection<int, TomaBarrera>
     */
    private function barreras(Collection $ids): Collection
    {
        return TomaBarrera::query()
            ->select('toma_barrera.*', 'tomas.tratamiento_id')
            ->join('tomas', 'tomas.id', '=', 'toma_barrera.toma_id')
            ->whereIn('tomas.tratamiento_id', $ids)
            ->where('tomas.estado', EstadoToma::NoTomada)
            ->where('tomas.programada_para', '>=', now()->subDays(self::DIAS_BARRERAS))
            ->whereNotNull('toma_barrera.barrera_id')
            ->with('barrera')
            ->get();
    }

    /**
     * Fecha de inicio del tratamiento: la primera pauta.
     */
    private function inicio(Tratamiento $tratamiento): CarbonImmutable
    {
        $inicio = $tratamiento->pautas->min('inicio') ?? $tratamiento->created_at;

        return CarbonImmutable::instance($inicio)->startOfDay();
    }

    /**
     * Fase inicial del tratamiento: los primeros N días desde que empezó [A CONFIRMAR].
     */
    private function enIniciacion(Tratamiento $tratamiento): bool
    {
        return $this->inicio($tratamiento)->greaterThan(today()->subDays($this->ajustes->entero('dias_fase_iniciacion')));
    }

    /**
     * Pauta abreviada mañana-mediodía-noche (1-0-1): número de tomas en cada franja.
     */
    private function pautaAbreviada(Tratamiento $tratamiento): string
    {
        $pauta = $tratamiento->pautaVigente;

        if ($pauta !== null) {
            // La relación ya está cargada: evita otra consulta al derivar una pauta por horas.
            $pauta->setRelation('tratamiento', $tratamiento);

            return $pauta->corta();
        }

        // Indicado por el profesional y aún no confirmado por el paciente.
        return Momentos::corta($tratamiento->pauta_propuesta['momentos'] ?? null);
    }

    /**
     * Adherencia global del paciente (todas sus tomas) a partir del resumen por tratamiento.
     *
     * @param  array<int, array{tomadas: int, total: int}>  $resumen
     */
    private function global(Paciente $paciente, array $resumen): ?int
    {
        $filas = $paciente->tratamientos->map(fn (Tratamiento $t): array => $resumen[$t->id]);
        $total = $filas->sum('total');

        return $total > 0 ? (int) round($filas->sum('tomadas') / $total * 100) : null;
    }
}
