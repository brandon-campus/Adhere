<?php

namespace App\Filament\Resources\SolicitudesEliminacion;

use App\Filament\Resources\SolicitudesEliminacion\Pages\ListSolicitudesEliminacion;
use App\Models\SolicitudEliminacion;
use App\Services\EliminacionDatosPaciente;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SolicitudEliminacionResource extends Resource
{
    /** Plazo legal de respuesta (RGPD, art. 12.3): un mes. */
    public const DIAS_PLAZO = 30;

    protected static ?string $model = SolicitudEliminacion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrash;

    protected static string|UnitEnum|null $navigationGroup = 'Privacidad y legal';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Solicitudes de eliminación';

    protected static ?string $modelLabel = 'solicitud de eliminación';

    protected static ?string $pluralModelLabel = 'solicitudes de eliminación';

    protected static ?string $slug = 'solicitudes-eliminacion';

    public static function getNavigationBadge(): ?string
    {
        $pendientes = SolicitudEliminacion::query()->where('estado', 'pendiente')->count();

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_paciente')
                    ->label('Paciente')
                    ->searchable()
                    ->fontFamily('mono')
                    ->weight('medium'),
                TextColumn::make('paciente.centro.nombre')
                    ->label('Centro')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Solicitada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->description(fn (SolicitudEliminacion $record): ?string => $record->estado === 'pendiente'
                        ? self::textoPlazo($record)
                        : null),
                TextColumn::make('estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::estados()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'warning',
                        'procesada' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('procesador.name')
                    ->label('Atendida por')
                    ->description(fn (SolicitudEliminacion $record): ?string => $record->procesada_at?->format('d/m/Y H:i'))
                    ->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->options(self::estados())
                    ->default('pendiente'),
            ])
            ->recordActions([
                Action::make('eliminar')
                    ->label('Eliminar datos')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (SolicitudEliminacion $record): bool => $record->estado === 'pendiente')
                    ->modalHeading(fn (SolicitudEliminacion $record): string => "Eliminar los datos de {$record->codigo_paciente}")
                    ->modalDescription('Se borran de forma definitiva sus tratamientos, tomas, barreras, consentimientos, alertas, intervenciones, notas y conversaciones. No se puede deshacer.')
                    ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                    ->schema(fn (SolicitudEliminacion $record): array => [
                        TextInput::make('confirmacion')
                            ->label("Escribe {$record->codigo_paciente} para confirmar")
                            ->required()
                            ->in([$record->codigo_paciente])
                            ->validationMessages(['in' => 'El código no coincide.']),
                    ])
                    ->modalSubmitActionLabel('Eliminar definitivamente')
                    ->action(fn (SolicitudEliminacion $record, EliminacionDatosPaciente $eliminacion) => $eliminacion->procesar($record, auth()->user(), request()->ip()))
                    ->successNotificationTitle('Datos eliminados'),
                Action::make('rechazar')
                    ->label('Rechazar')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (SolicitudEliminacion $record): bool => $record->estado === 'pendiente')
                    ->requiresConfirmation()
                    ->modalDescription('Úsalo solo si la solicitud no procede (por ejemplo, un duplicado o un error). Comunícalo al paciente por el canal del estudio.')
                    ->action(fn (SolicitudEliminacion $record, EliminacionDatosPaciente $eliminacion) => $eliminacion->rechazar($record, auth()->user()))
                    ->successNotificationTitle('Solicitud rechazada'),
            ]);
    }

    public static function textoPlazo(SolicitudEliminacion $solicitud): string
    {
        $restantes = self::DIAS_PLAZO - (int) $solicitud->created_at->diffInDays(now());

        return $restantes >= 0 ? "Quedan {$restantes} días de plazo" : 'Plazo vencido hace '.abs($restantes).' días';
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return ['pendiente' => 'Pendiente', 'procesada' => 'Datos eliminados', 'rechazada' => 'Rechazada'];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSolicitudesEliminacion::route('/'),
        ];
    }
}
