<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoPaciente;
use App\Enums\Rol;
use App\Filament\Resources\Centros\CentroResource;
use App\Models\Centro;
use App\Services\AdherenciaService;
use App\Services\MetricasAdministracion;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AdherenciaPorCentro extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    /** @var array<int, int|null>|null */
    private ?array $porcentajes = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Centros')
            ->description('Adherencia de los últimos 30 días por centro.')
            ->query(fn (): Builder => Centro::query()->where('activo', true))
            ->columns([
                TextColumn::make('nombre')
                    ->weight('medium')
                    ->description(fn (Centro $record): string => $record->codigo),
                TextColumn::make('medicos_count')
                    ->label('Profesionales')
                    ->counts(['profesionales as medicos_count' => fn (Builder $query) => $query->where('rol', Rol::Medico)->whereNull('bloqueado_at')])
                    ->alignCenter(),
                TextColumn::make('pacientes_activos_count')
                    ->label('Pacientes activos')
                    ->counts(['pacientes as pacientes_activos_count' => fn (Builder $query) => $query->where('estado', EstadoPaciente::Activo)])
                    ->alignCenter(),
                TextColumn::make('pacientes_pendientes_count')
                    ->label('Códigos sin canjear')
                    ->counts(['pacientes as pacientes_pendientes_count' => fn (Builder $query) => $query->where('estado', EstadoPaciente::Pendiente)])
                    ->alignCenter(),
                TextColumn::make('adherencia')
                    ->label('Adherencia')
                    ->state(fn (Centro $record): ?int => $this->porcentajes()[$record->id] ?? null)
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Sin datos' : "{$state} %")
                    ->placeholder('Sin datos')
                    ->badge()
                    ->color(fn (?int $state): string => ResumenGeneral::colorNivel(app(AdherenciaService::class)->nivel($state)))
                    ->alignCenter(),
            ])
            ->recordUrl(fn (Centro $record): string => CentroResource::getUrl('edit', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Todavía no hay centros activos')
            ->emptyStateDescription('Créalos en Organización → Centros.');
    }

    /**
     * @return array<int, int|null>
     */
    private function porcentajes(): array
    {
        return $this->porcentajes ??= app(MetricasAdministracion::class)->adherenciaPorCentro(...app(AdherenciaService::class)->periodoActual());
    }
}
