<?php

namespace App\Filament\Resources\Centros;

use App\Enums\Rol;
use App\Filament\Resources\Centros\Pages\CreateCentro;
use App\Filament\Resources\Centros\Pages\EditCentro;
use App\Filament\Resources\Centros\Pages\ListCentros;
use App\Models\Centro;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CentroResource extends Resource
{
    protected static ?string $model = Centro::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'centro';

    protected static ?string $pluralModelLabel = 'centros';

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del centro')
                ->columns(2)
                ->schema([
                    TextInput::make('nombre')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('codigo')
                        ->label('Código')
                        ->helperText('Tres letras. Forma parte del código de cada paciente: PAC-XXX-NNN. No se puede cambiar cuando el centro ya tiene pacientes.')
                        ->required()
                        ->length(3)
                        ->regex('/^[A-Za-z]{3}$/')
                        ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state))
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Centro $record): bool => $record?->pacientes()->exists() ?? false),
                    Toggle::make('activo')
                        ->helperText('Un centro inactivo no aparece al dar de alta profesionales.')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('codigo')
                    ->label('Código')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('medicos_count')
                    ->label('Profesionales')
                    ->counts(['profesionales as medicos_count' => fn (Builder $query) => $query->where('rol', Rol::Medico)])
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('pacientes_count')
                    ->label('Pacientes')
                    ->counts('pacientes')
                    ->sortable()
                    ->alignCenter(),
                ToggleColumn::make('activo'),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nombre')
            ->filters([
                TernaryFilter::make('activo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Centro $record): bool => ! $record->pacientes()->exists() && ! $record->profesionales()->withTrashed()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCentros::route('/'),
            'create' => CreateCentro::route('/create'),
            'edit' => EditCentro::route('/{record}/edit'),
        ];
    }
}
