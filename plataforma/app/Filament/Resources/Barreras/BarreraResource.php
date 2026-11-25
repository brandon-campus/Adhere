<?php

namespace App\Filament\Resources\Barreras;

use App\Enums\DimensionOms;
use App\Filament\Resources\Barreras\Pages\CreateBarrera;
use App\Filament\Resources\Barreras\Pages\EditBarrera;
use App\Filament\Resources\Barreras\Pages\ListBarreras;
use App\Filament\Support\Traducible;
use App\Models\Barrera;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class BarreraResource extends Resource
{
    /** Máximo de barreras en la vista sencilla de la app (PRD §5.3). */
    public const MAXIMO_VISTA_SIMPLE = 6;

    protected static ?string $model = Barrera::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Biblioteca clínica';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'barrera';

    protected static ?string $pluralModelLabel = 'barreras';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Barrera')
                ->columns(2)
                ->schema([
                    Select::make('dimension_oms')
                        ->label('Dimensión OMS')
                        ->options(self::dimensiones())
                        ->required()
                        ->native(false),
                    TextInput::make('slug')
                        ->label('Identificador')
                        ->helperText('Sin espacios ni acentos. Se usa en la exportación.')
                        ->required()
                        ->maxLength(60)
                        ->alphaDash()
                        ->dehydrateStateUsing(fn (string $state): string => Str::slug($state))
                        ->unique(ignoreRecord: true),
                    Toggle::make('en_vista_simple')
                        ->label('Mostrar en la vista sencilla')
                        ->helperText('Máximo '.self::MAXIMO_VISTA_SIMPLE.' barreras activas.')
                        ->rules([
                            fn (?Barrera $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $enUso = Barrera::query()
                                    ->where('en_vista_simple', true)
                                    ->where('activa', true)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->count();

                                if ($value && $enUso >= self::MAXIMO_VISTA_SIMPLE) {
                                    $fail('Ya hay '.self::MAXIMO_VISTA_SIMPLE.' barreras en la vista sencilla. Quita otra primero.');
                                }
                            },
                        ]),
                    Toggle::make('activa')
                        ->helperText('Las inactivas no se ofrecen al paciente; su historial se conserva.')
                        ->default(true),
                    Traducible::pestanas(fn (string $idioma, bool $principal): array => [
                        TextInput::make("texto.{$idioma}")
                            ->label('Texto para el paciente')
                            ->required($principal)
                            ->maxLength(160),
                        Textarea::make("recomendacion.{$idioma}")
                            ->label('Recomendación para el paciente')
                            ->helperText('Se muestra al paciente después de reportar la barrera.')
                            ->rows(3),
                        Textarea::make("sugerencia_medico.{$idioma}")
                            ->label('Sugerencia para el facultativo')
                            ->helperText('Aparece en la ficha del paciente cuando es su barrera más frecuente.')
                            ->rows(3),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('texto')
                    ->label('Texto para el paciente')
                    ->searchable(query: Traducible::busqueda('texto'))
                    ->wrap()
                    ->weight('medium'),
                TextColumn::make('dimension_oms')
                    ->label('Dimensión OMS')
                    ->badge()
                    ->formatStateUsing(fn (DimensionOms $state): string => $state->etiqueta())
                    ->color(fn (DimensionOms $state): string => match ($state) {
                        DimensionOms::Paciente => 'info',
                        DimensionOms::Tratamiento => 'warning',
                        DimensionOms::Enfermedad => 'success',
                        DimensionOms::Sistema => 'primary',
                        DimensionOms::Socioeconomica => 'danger',
                    }),
                IconColumn::make('en_vista_simple')
                    ->label('Vista sencilla')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('reportes_count')
                    ->label('Reportes')
                    ->counts('reportes')
                    ->sortable()
                    ->alignCenter(),
                ToggleColumn::make('activa'),
            ])
            ->defaultSort('orden')
            ->reorderable('orden')
            ->filters([
                SelectFilter::make('dimension_oms')
                    ->label('Dimensión OMS')
                    ->options(self::dimensiones()),
                TernaryFilter::make('en_vista_simple')->label('Vista sencilla'),
                TernaryFilter::make('activa'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function dimensiones(): array
    {
        return collect(DimensionOms::cases())->mapWithKeys(fn (DimensionOms $dimension): array => [$dimension->value => $dimension->etiqueta()])->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBarreras::route('/'),
            'create' => CreateBarrera::route('/create'),
            'edit' => EditBarrera::route('/{record}/edit'),
        ];
    }
}
