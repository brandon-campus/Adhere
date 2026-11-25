<?php

namespace App\Filament\Resources\Enfermedades;

use App\Filament\Resources\Enfermedades\Pages\CreateEnfermedad;
use App\Filament\Resources\Enfermedades\Pages\EditEnfermedad;
use App\Filament\Resources\Enfermedades\Pages\ListEnfermedades;
use App\Filament\Support\Traducible;
use App\Models\Enfermedad;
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
use Illuminate\Support\Str;
use UnitEnum;

class EnfermedadResource extends Resource
{
    protected static ?string $model = Enfermedad::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Biblioteca clínica';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'enfermedad';

    protected static ?string $pluralModelLabel = 'enfermedades';

    protected static ?string $slug = 'enfermedades';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Enfermedad')
                ->columns(3)
                ->schema([
                    TextInput::make('slug')
                        ->label('Identificador')
                        ->helperText('Sin espacios ni acentos. Se usa en la importación de fármacos.')
                        ->required()
                        ->maxLength(60)
                        ->alphaDash()
                        ->dehydrateStateUsing(fn (string $state): string => Str::slug($state))
                        ->unique(ignoreRecord: true),
                    TextInput::make('orden')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Toggle::make('activa')
                        ->label('Activa en el piloto')
                        ->helperText('Solo las activas se ofrecen a los pacientes.')
                        ->inline(false),
                    Traducible::pestanas(fn (string $idioma, bool $principal): array => [
                        TextInput::make("nombre.{$idioma}")
                            ->label('Nombre')
                            ->required($principal)
                            ->maxLength(120),
                    ], 'Nombre'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->searchable(query: Traducible::busqueda('nombre'))
                    ->weight('medium'),
                TextColumn::make('slug')
                    ->label('Identificador')
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('farmacos_count')
                    ->label('Fármacos')
                    ->counts('farmacos')
                    ->alignCenter(),
                TextColumn::make('contenidos_count')
                    ->label('Contenidos')
                    ->counts('contenidos')
                    ->alignCenter(),
                ToggleColumn::make('activa')
                    ->label('Activa en el piloto'),
            ])
            ->defaultSort('orden')
            ->reorderable('orden')
            ->filters([
                TernaryFilter::make('activa')->label('Activa en el piloto'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Enfermedad $record): bool => ! $record->farmacos()->exists() && ! $record->contenidos()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnfermedades::route('/'),
            'create' => CreateEnfermedad::route('/create'),
            'edit' => EditEnfermedad::route('/{record}/edit'),
        ];
    }
}
