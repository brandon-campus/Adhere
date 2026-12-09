<?php

namespace App\Filament\Resources\AuditoriaAccesos;

use App\Filament\Resources\AuditoriaAccesos\Pages\ListAuditoriaAccesos;
use App\Models\AuditoriaAcceso;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AuditoriaAccesoResource extends Resource
{
    protected static ?string $model = AuditoriaAcceso::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Privacidad y legal';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Auditoría de accesos';

    protected static ?string $modelLabel = 'acceso';

    protected static ?string $pluralModelLabel = 'auditoría de accesos';

    protected static ?string $slug = 'auditoria';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('usuario.name')
                    ->label('Profesional')
                    ->searchable()
                    ->description(fn (AuditoriaAcceso $record): ?string => $record->usuario?->email),
                TextColumn::make('accion')
                    ->label('Acción')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => self::etiquetaAccion($state)),
                TextColumn::make('paciente.codigo')
                    ->label('Paciente')
                    ->fontFamily('mono')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('ip')
                    ->label('IP')
                    ->color('gray')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Profesional')
                    ->relationship('usuario', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('hasta')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['desde'] ?? null, fn (Builder $query, string $desde) => $query->whereDate('created_at', '>=', $desde))
                        ->when($data['hasta'] ?? null, fn (Builder $query, string $hasta) => $query->whereDate('created_at', '<=', $hasta))),
            ]);
    }

    public static function etiquetaAccion(string $accion): string
    {
        if (str_starts_with($accion, 'eliminar_datos:')) {
            return 'Eliminación de datos ('.substr($accion, strlen('eliminar_datos:')).')';
        }

        return match ($accion) {
            'ver_ficha' => 'Ver ficha',
            'exportar' => 'Exportación',
            'restablecer_pin' => 'Restablecer PIN',
            default => str_replace('_', ' ', ucfirst($accion)),
        };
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
            'index' => ListAuditoriaAccesos::route('/'),
        ];
    }
}
