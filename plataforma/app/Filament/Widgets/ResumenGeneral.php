<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Enums\Rol;
use App\Enums\TipoAlerta;
use App\Filament\Resources\Farmacos\FarmacoResource;
use App\Filament\Resources\Pacientes\PacienteResource;
use App\Filament\Resources\Profesionales\ProfesionalResource;
use App\Filament\Resources\SolicitudesEliminacion\SolicitudEliminacionResource;
use App\Models\Alerta;
use App\Models\Centro;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\SolicitudEliminacion;
use App\Models\User;
use App\Services\AdherenciaService;
use App\Services\Ajustes;
use App\Services\MetricasAdministracion;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ResumenGeneral extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '120s';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        return [
            $this->pacientes(),
            $this->adherencia(),
            $this->tomasDeHoy(),
            $this->alertas(),
            $this->profesionales(),
            $this->pendientes(),
        ];
    }

    private function pacientes(): Stat
    {
        $porEstado = Paciente::query()->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado');
        $nuevos = Paciente::query()->where('vinculado_at', '>=', now()->subDays(30))->count();

        return Stat::make('Pacientes activos', (int) ($porEstado[EstadoPaciente::Activo->value] ?? 0))
            ->description(sprintf('%d nuevos en 30 días · %d códigos sin canjear', $nuevos, (int) ($porEstado[EstadoPaciente::Pendiente->value] ?? 0)))
            ->icon(Heroicon::OutlinedIdentification)
            ->url(PacienteResource::getUrl('index'));
    }

    private function adherencia(): Stat
    {
        $adherencia = app(AdherenciaService::class);
        $metricas = app(MetricasAdministracion::class);

        $actual = $metricas->adherenciaGlobal(...$adherencia->periodoActual())['porcentaje'];
        $anterior = $metricas->adherenciaGlobal(...$adherencia->periodoAnterior())['porcentaje'];
        $nivel = $adherencia->nivel($actual);
        $serie = collect($metricas->adherenciaSemanal(8))->pluck('porcentaje')->map(fn (?int $valor): int => $valor ?? 0)->all();

        $stat = Stat::make('Adherencia global', $actual === null ? 'Sin datos' : "{$actual} %")
            ->chart($serie)
            ->color(self::colorNivel($nivel))
            ->icon(Heroicon::OutlinedHeart);

        if ($actual === null || $anterior === null) {
            return $stat->description('Últimos '.app(Ajustes::class)->entero('periodo_adherencia_dias').' días');
        }

        $diferencia = $actual - $anterior;

        return $stat
            ->description(match (true) {
                $diferencia > 0 => "+{$diferencia} puntos frente al periodo anterior",
                $diferencia < 0 => "{$diferencia} puntos frente al periodo anterior",
                default => 'Igual que el periodo anterior',
            })
            ->descriptionIcon($diferencia >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->descriptionColor($diferencia >= 0 ? 'success' : 'danger');
    }

    private function tomasDeHoy(): Stat
    {
        $hoy = app(MetricasAdministracion::class)->tomasDeHoy();
        $programadas = array_sum($hoy);

        return Stat::make('Tomas de hoy', "{$hoy[EstadoToma::Tomada->value]} / {$programadas}")
            ->description(sprintf(
                '%d pendientes · %d no tomadas · %d sin registro',
                $hoy[EstadoToma::Pendiente->value],
                $hoy[EstadoToma::NoTomada->value],
                $hoy[EstadoToma::SinRegistro->value],
            ))
            ->icon(Heroicon::OutlinedClock);
    }

    private function alertas(): Stat
    {
        $abiertas = Alerta::query()->whereNull('revisada_at')->selectRaw('tipo, COUNT(*) AS total')->groupBy('tipo')->pluck('total', 'tipo');
        $total = (int) $abiertas->sum();
        $criticas = (int) ($abiertas[TipoAlerta::Critica->value] ?? 0);

        return Stat::make('Alertas sin revisar', $total)
            ->description(sprintf(
                '%d adherencia crítica · %d sin registro · %d inventario',
                $criticas,
                (int) ($abiertas[TipoAlerta::SinRegistro->value] ?? 0),
                (int) ($abiertas[TipoAlerta::Inventario->value] ?? 0),
            ))
            ->color($criticas > 0 ? 'danger' : 'gray')
            ->icon(Heroicon::OutlinedBellAlert);
    }

    private function profesionales(): Stat
    {
        $medicos = User::query()->where('rol', Rol::Medico);

        return Stat::make('Profesionales', (clone $medicos)->whereNull('bloqueado_at')->count())
            ->description(sprintf(
                'en %d centros · %d bloqueados · %d sin primer acceso',
                Centro::query()->where('activo', true)->count(),
                (clone $medicos)->whereNotNull('bloqueado_at')->count(),
                (clone $medicos)->where('debe_cambiar_password', true)->count(),
            ))
            ->icon(Heroicon::OutlinedUserGroup)
            ->url(ProfesionalResource::getUrl('index'));
    }

    private function pendientes(): Stat
    {
        $solicitudes = SolicitudEliminacion::query()->where('estado', 'pendiente')->count();
        $farmacos = Farmaco::query()->where('pendiente_revision', true)->count();

        return Stat::make('Tareas pendientes', $solicitudes + $farmacos)
            ->description(sprintf('%d solicitudes de eliminación · %d fármacos por revisar', $solicitudes, $farmacos))
            ->color($solicitudes > 0 ? 'danger' : ($farmacos > 0 ? 'warning' : 'success'))
            ->icon(Heroicon::OutlinedInboxStack)
            ->url($solicitudes > 0 ? SolicitudEliminacionResource::getUrl('index') : FarmacoResource::getUrl('index', ['tab' => 'pendientes']));
    }

    public static function colorNivel(NivelAdherencia $nivel): string
    {
        return match ($nivel) {
            NivelAdherencia::Buena => 'success',
            NivelAdherencia::Mejorable => 'warning',
            NivelAdherencia::Critica => 'danger',
            NivelAdherencia::SinDatos => 'gray',
        };
    }
}
