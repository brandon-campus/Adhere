<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SolicitudesEliminacion\SolicitudEliminacionResource;
use App\Models\SolicitudEliminacion;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class SolicitudesPendientes extends TableWidget
{
    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Solicitudes de eliminación pendientes')
            ->description('RGPD: hay un mes para responder.')
            ->query(fn (): Builder => SolicitudEliminacion::query()->where('estado', 'pendiente')->oldest())
            ->columns([
                TextColumn::make('codigo_paciente')
                    ->label('Paciente')
                    ->fontFamily('mono')
                    ->weight('medium'),
                TextColumn::make('created_at')
                    ->label('Solicitada')
                    ->date('d/m/Y')
                    ->description(fn (SolicitudEliminacion $record): string => SolicitudEliminacionResource::textoPlazo($record))
                    ->color(fn (SolicitudEliminacion $record): ?string => $record->created_at->diffInDays(now()) > SolicitudEliminacionResource::DIAS_PLAZO - 7 ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('atender')
                    ->label('Atender')
                    ->url(SolicitudEliminacionResource::getUrl('index')),
            ])
            ->paginated([5])
            ->emptyStateHeading('Ninguna solicitud pendiente')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
