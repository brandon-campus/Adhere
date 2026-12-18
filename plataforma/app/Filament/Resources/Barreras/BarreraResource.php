<?php

namespace App\Filament\Resources\Barreras;

use App\Enums\DimensionOms;
use App\Enums\MenuBarrera;
use App\Enums\TipoNoAdherencia;
use App\Filament\Resources\Barreras\Pages\CreateBarrera;
use App\Filament\Resources\Barreras\Pages\EditBarrera;
use App\Filament\Resources\Barreras\Pages\ListBarreras;
use App\Filament\Support\Traducible;
use App\Models\Barrera;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class BarreraResource extends Resource
{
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
                    Select::make('tipo_no_adherencia')
                        ->label('Tipo de no adherencia')
                        ->options(self::tiposNoAdherencia())
                        ->native(false),
                    TextInput::make('slug')
                        ->label('Identificador')
                        ->helperText('Sin espacios ni acentos. Se usa en la exportación.')
                        ->required()
                        ->maxLength(60)
                        ->alphaDash()
                        ->dehydrateStateUsing(fn (string $state): string => Str::slug($state))
                        ->unique(ignoreRecord: true),
                    TextInput::make('codigo')
                        ->label('Código')
                        ->helperText('Número de la subbarrera en el catálogo OMS de Adhere (p. ej. 1.6).')
                        ->maxLength(20),
                    TextInput::make('nombre')
                        ->label('Nombre clínico')
                        ->helperText('El que ve el profesional. Vacío: se usa el texto para el paciente.')
                        ->maxLength(120),
                    Select::make('menu')
                        ->label('Dónde se ofrece al paciente')
                        ->helperText('En «¿Por qué no la has tomado?». Vacío: solo clasifica lo que detecta el asistente.')
                        ->options(self::menus())
                        ->native(false),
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
            Section::make('Detección en el chat')
                ->description('Referencia del catálogo de Adhere. No cambia lo que detecta el asistente: sus instrucciones están en n8n.')
                ->schema([
                    Textarea::make('frases_ejemplo')
                        ->label('Ejemplos de frases')
                        ->rows(3)
                        ->maxLength(5000),
                    Textarea::make('palabras_clave')
                        ->label('Palabras clave')
                        ->helperText('Separadas por comas.')
                        ->rows(2)
                        ->maxLength(5000),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código'),
                TextColumn::make('nombre')
                    ->label('Nombre clínico')
                    ->searchable()
                    ->wrap(),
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
                TextColumn::make('tipo_no_adherencia')
                    ->label('Tipo de no adherencia')
                    ->formatStateUsing(fn (TipoNoAdherencia $state): string => $state->etiqueta())
                    ->placeholder('—'),
                TextColumn::make('frases_ejemplo')
                    ->label('Ejemplos de frases')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('palabras_clave')
                    ->label('Palabras clave')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('menu')
                    ->label('Se ofrece en')
                    ->formatStateUsing(fn (MenuBarrera $state): string => $state->etiqueta())
                    ->placeholder('Solo clasificación'),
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
                SelectFilter::make('menu')
                    ->label('Se ofrece en')
                    ->options(self::menus()),
                SelectFilter::make('tipo_no_adherencia')
                    ->label('Tipo de no adherencia')
                    ->options(self::tiposNoAdherencia()),
                // Las inactivas (entre ellas, el catálogo provisional) se ven quitando este filtro.
                TernaryFilter::make('activa')
                    ->default(true),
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

    /**
     * @return array<string, string>
     */
    public static function tiposNoAdherencia(): array
    {
        return collect(TipoNoAdherencia::cases())->mapWithKeys(fn (TipoNoAdherencia $tipo): array => [$tipo->value => $tipo->etiqueta()])->all();
    }

    /**
     * @return array<string, string>
     */
    public static function menus(): array
    {
        return collect(MenuBarrera::cases())->mapWithKeys(fn (MenuBarrera $menu): array => [$menu->value => $menu->etiqueta()])->all();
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
