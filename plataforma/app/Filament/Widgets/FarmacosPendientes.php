<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Farmacos\FarmacoResource;
use App\Models\Farmaco;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class FarmacosPendientes extends TableWidget
{
    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Fármacos pendientes de revisión')
            ->description('Añadidos por pacientes desde «No encuentro mi medicamento».')
            ->query(fn (): Builder => Farmaco::query()->where('pendiente_revision', true)->latest())
            ->columns([
                TextColumn::make('nombre_comercial')
                    ->label('Nombre')
                    ->weight('medium')
                    ->description(fn (Farmaco $record): string => $record->principio_activo),
                TextColumn::make('created_at')
                    ->label('Añadido')
                    ->since(),
            ])
            ->recordActions([
                Action::make('revisar')
                    ->label('Revisar')
                    ->url(fn (Farmaco $record): string => FarmacoResource::getUrl('edit', ['record' => $record])),
            ])
            ->paginated([5])
            ->emptyStateHeading('Biblioteca al día')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
