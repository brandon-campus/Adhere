<?php

namespace App\Filament\Resources\Contenidos;

use App\Enums\TipoContenido;
use App\Filament\Resources\Contenidos\Pages\CreateContenido;
use App\Filament\Resources\Contenidos\Pages\EditContenido;
use App\Filament\Resources\Contenidos\Pages\ListContenidos;
use App\Filament\Support\Traducible;
use App\Models\Contenido;
use App\Models\Enfermedad;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ContenidoResource extends Resource
{
    protected static ?string $model = Contenido::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Biblioteca clínica';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Contenidos de Mi enfermedad';

    protected static ?string $modelLabel = 'contenido';

    protected static ?string $pluralModelLabel = 'contenidos';

    public static function form(Schema $schema): Schema
    {
        $esTipo = fn (Get $get, TipoContenido ...$tipos): bool => in_array($get('tipo') instanceof TipoContenido ? $get('tipo')->value : $get('tipo'), array_map(fn (TipoContenido $tipo): string => $tipo->value, $tipos), true);

        return $schema->components([
            Section::make('Contenido')
                ->columns(3)
                ->schema([
                    Select::make('enfermedad_id')
                        ->label('Enfermedad')
                        ->options(self::enfermedades())
                        ->default(fn (): ?int => request()->integer('enfermedad') ?: null)
                        ->required()
                        ->native(false),
                    Select::make('tipo')
                        ->options(self::tipos())
                        ->required()
                        ->live()
                        ->native(false),
                    Toggle::make('activo')
                        ->default(true)
                        ->inline(false),
                    Traducible::pestanas(fn (string $idioma, bool $principal): array => [
                        TextInput::make("titulo.{$idioma}")
                            ->label('Título')
                            ->required($principal)
                            ->maxLength(160),
                        Textarea::make("cuerpo.{$idioma}")
                            ->label(fn (Get $get): string => $esTipo($get, TipoContenido::Texto) ? 'Texto' : 'Descripción (opcional)')
                            ->required(fn (Get $get): bool => $principal && $esTipo($get, TipoContenido::Texto))
                            ->rows(6),
                        TextInput::make("url.{$idioma}")
                            ->label(fn (Get $get): string => $esTipo($get, TipoContenido::Video) ? 'Enlace de YouTube' : 'Enlace del audio')
                            ->helperText(fn (Get $get): string => $esTipo($get, TipoContenido::Video)
                                ? 'Se reproduce desde youtube-nocookie.com, sin cookies de seguimiento.'
                                : 'Si un idioma no tiene audio, el paciente no ve la tarjeta en ese idioma.')
                            ->url()
                            ->required(fn (Get $get): bool => $principal && $esTipo($get, TipoContenido::Video))
                            ->visible(fn (Get $get): bool => $esTipo($get, TipoContenido::Video, TipoContenido::Audio)),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('enfermedad'))
            ->defaultGroup(self::grupoPorEnfermedad())
            ->groupingSettingsHidden()
            ->collapsedGroupsByDefault()
            ->columns([
                TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable(query: Traducible::busqueda('titulo'))
                    ->wrap()
                    ->weight('medium'),
                TextColumn::make('tipo')
                    ->badge()
                    ->formatStateUsing(fn (TipoContenido $state): string => self::tipos()[$state->value])
                    ->color(fn (TipoContenido $state): string => match ($state) {
                        TipoContenido::Video => 'danger',
                        TipoContenido::Texto => 'info',
                        TipoContenido::Audio => 'warning',
                    }),
                ToggleColumn::make('activo'),
            ])
            ->defaultSort('orden')
            ->reorderable('orden')
            ->filters([
                SelectFilter::make('enfermedad_id')
                    ->label('Enfermedad')
                    ->options(self::enfermedades()),
                SelectFilter::make('tipo')
                    ->options(self::tipos()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * Un grupo plegable por enfermedad, en el orden de la enfermedad, con un enlace para crear
     * un contenido nuevo ya asignado a ella.
     */
    private static function grupoPorEnfermedad(): Group
    {
        return Group::make('enfermedad_id')
            ->label('Enfermedad')
            ->titlePrefixedWithLabel(false)
            ->getTitleFromRecordUsing(fn (Contenido $record): string => (string) $record->enfermedad?->nombre)
            ->getDescriptionFromRecordUsing(fn (Contenido $record): Htmlable => new HtmlString(sprintf(
                '%s · <a href="%s" x-on:click.stop class="fi-link font-semibold text-primary-600 hover:underline">+ %s</a>',
                self::cantidad($record->enfermedad?->contenidos()->count() ?? 0),
                e(self::getUrl('create', ['enfermedad' => $record->enfermedad_id])),
                'Nuevo contenido',
            )))
            ->orderQueryUsing(fn (Builder $query, string $direction): Builder => $query
                ->orderBy(Enfermedad::query()->select('orden')->whereColumn('enfermedades.id', 'contenidos.enfermedad_id'), $direction)
                ->orderBy('enfermedad_id', $direction))
            ->collapsible();
    }

    /**
     * Enfermedades que todavía no tienen ningún contenido (no aparecen como grupo en la tabla).
     *
     * @return Collection<int, Enfermedad>
     */
    public static function enfermedadesSinContenidos(): Collection
    {
        return Enfermedad::query()->whereDoesntHave('contenidos')->orderBy('orden')->get();
    }

    private static function cantidad(int $total): string
    {
        return $total === 1 ? '1 contenido' : "{$total} contenidos";
    }

    /**
     * @return array<string, string>
     */
    public static function tipos(): array
    {
        return [
            TipoContenido::Video->value => 'Vídeo',
            TipoContenido::Texto->value => 'Texto',
            TipoContenido::Audio->value => 'Audio',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function enfermedades(): array
    {
        return Enfermedad::query()->orderBy('orden')->get()->mapWithKeys(fn (Enfermedad $enfermedad): array => [$enfermedad->id => $enfermedad->nombre])->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContenidos::route('/'),
            'create' => CreateContenido::route('/create'),
            'edit' => EditContenido::route('/{record}/edit'),
        ];
    }
}
