<?php

namespace App\Filament\Resources\Farmacos;

use App\Filament\Resources\Farmacos\Pages\CreateFarmaco;
use App\Filament\Resources\Farmacos\Pages\EditFarmaco;
use App\Filament\Resources\Farmacos\Pages\ListFarmacos;
use App\Filament\Support\Traducible;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class FarmacoResource extends Resource
{
    protected static ?string $model = Farmaco::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Biblioteca clínica';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'fármaco';

    protected static ?string $pluralModelLabel = 'fármacos';

    protected static ?string $recordTitleAttribute = 'nombre_comercial';

    public static function getNavigationBadge(): ?string
    {
        $pendientes = Farmaco::query()->where('pendiente_revision', true)->count();

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pendientes de revisión';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación')
                ->columns(3)
                ->schema([
                    TextInput::make('nombre_comercial')
                        ->label('Nombre comercial')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('principio_activo')
                        ->label('Principio activo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('concentracion')
                        ->label('Concentración')
                        ->placeholder('10 mg')
                        ->maxLength(60),
                    Select::make('enfermedades')
                        ->label('Enfermedades asociadas')
                        ->relationship('enfermedades', 'slug', fn (Builder $query) => $query->orderBy('orden'))
                        ->getOptionLabelFromRecordUsing(fn (Enfermedad $record): string => $record->nombre)
                        ->multiple()
                        ->preload()
                        ->columnSpan(2),
                    CheckboxList::make('unidades')
                        ->label('Formas y unidades')
                        ->options(self::unidades())
                        ->required()
                        ->columns(3),
                ]),
            Section::make('Información para el paciente')
                ->description('Cada apartado se muestra en «Tratamiento». En la vista sencilla solo aparece «¿Para qué sirve?».')
                ->schema([
                    Traducible::pestanas(fn (string $idioma, bool $principal): array => [
                        Textarea::make("para_que_sirve.{$idioma}")->label('¿Para qué sirve?')->rows(3),
                        Textarea::make("si_no_lo_tomo.{$idioma}")->label('¿Qué ocurre si no lo tomo?')->rows(3),
                        Textarea::make("como_se_administra.{$idioma}")->label('¿Cómo se administra?')->rows(3),
                        Textarea::make("efectos_secundarios.{$idioma}")->label('Efectos secundarios')->rows(3),
                        Textarea::make("otras_formas.{$idioma}")->label('Otras formas farmacéuticas')->rows(2),
                        Textarea::make("dosis_olvidada.{$idioma}")->label('¿Qué hago si olvido una dosis?')->rows(3),
                    ]),
                ]),
            Section::make('Verificación')
                ->columns(3)
                ->schema([
                    Textarea::make('fuente')
                        ->label('Fuente verificada')
                        ->helperText('Texto o URL de la ficha técnica consultada.')
                        ->rows(2)
                        ->columnSpan(2),
                    DatePicker::make('revisado_at')
                        ->label('Fecha de revisión')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->maxDate(now()),
                    Toggle::make('pendiente_revision')
                        ->label('Pendiente de revisión')
                        ->helperText('Alta desde «No encuentro mi medicamento». No aparece en el buscador de otros pacientes.'),
                    Toggle::make('activo')
                        ->helperText('Un fármaco inactivo no se ofrece en el buscador.')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre_comercial')
                    ->label('Nombre comercial')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Farmaco $record): ?string => $record->concentracion),
                TextColumn::make('principio_activo')
                    ->label('Principio activo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('enfermedades.nombre')
                    ->label('Enfermedades')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('pendiente_revision')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Pendiente de revisión' : 'Revisado')
                    ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                TextColumn::make('revisado_at')
                    ->label('Revisión')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('tratamientos_count')
                    ->label('Pacientes')
                    ->counts(['tratamientos' => fn (Builder $query) => $query->where('activo', true)])
                    ->sortable()
                    ->alignCenter(),
                ToggleColumn::make('activo'),
            ])
            ->defaultSort('nombre_comercial')
            ->filters([
                TernaryFilter::make('pendiente_revision')->label('Pendiente de revisión'),
                SelectFilter::make('enfermedades')
                    ->label('Enfermedad')
                    ->relationship('enfermedades', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Enfermedad $record): string => $record->nombre),
                TernaryFilter::make('activo'),
            ])
            ->recordActions([
                Action::make('revisar')
                    ->label('Marcar revisado')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Farmaco $record): bool => $record->pendiente_revision)
                    ->requiresConfirmation()
                    ->modalDescription('El fármaco pasará a estar disponible en el buscador para todos los pacientes.')
                    ->action(fn (Farmaco $record) => $record->update(['pendiente_revision' => false, 'revisado_at' => now()]))
                    ->successNotificationTitle('Fármaco revisado'),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('revisar')
                    ->label('Marcar revisados')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => Farmaco::query()->whereKey($records->modelKeys())->update(['pendiente_revision' => false, 'revisado_at' => now()]))
                    ->deselectRecordsAfterCompletion()
                    ->successNotificationTitle('Fármacos revisados'),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function unidades(): array
    {
        return [
            'comprimido' => 'Comprimido',
            'capsula' => 'Cápsula',
            'ml' => 'Mililitros (ml)',
            'gota' => 'Gotas',
            'sobre' => 'Sobre',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFarmacos::route('/'),
            'create' => CreateFarmaco::route('/create'),
            'edit' => EditFarmaco::route('/{record}/edit'),
        ];
    }
}
