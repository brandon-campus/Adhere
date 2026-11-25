<?php

namespace App\Filament\Resources\Pacientes;

use App\Enums\EstadoPaciente;
use App\Enums\Rol;
use App\Filament\Resources\Pacientes\Pages\CreatePaciente;
use App\Filament\Resources\Pacientes\Pages\ListPacientes;
use App\Models\Centro;
use App\Models\Enfermedad;
use App\Models\Paciente;
use App\Models\User;
use App\Services\ActivacionPaciente;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PacienteResource extends Resource
{
    protected static ?string $model = Paciente::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'paciente';

    protected static ?string $pluralModelLabel = 'pacientes';

    protected static ?string $recordTitleAttribute = 'codigo';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Nuevo código de paciente')
                ->description('El código se genera al azar entre los libres del centro. El paciente lo introduce en la app al registrarse; su nombre nunca se guarda en el servidor.')
                ->columns(2)
                ->schema([
                    Select::make('centro_id')
                        ->label('Centro')
                        ->options(fn (): array => Centro::query()->where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all())
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('medico_id', null))
                        ->native(false),
                    Select::make('medico_id')
                        ->label('Profesional responsable')
                        ->options(fn (Get $get): array => self::medicosDe($get('centro_id')))
                        ->required()
                        ->native(false),
                    Select::make('enfermedades')
                        ->label('Enfermedades (opcional)')
                        ->helperText('Se precargan en el registro del paciente.')
                        ->options(fn (): array => Enfermedad::query()->where('activa', true)->orderBy('orden')->get()->mapWithKeys(fn (Enfermedad $enfermedad): array => [$enfermedad->id => $enfermedad->nombre])->all())
                        ->multiple()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('medium')
                    ->fontFamily('mono'),
                TextColumn::make('centro.nombre')
                    ->label('Centro')
                    ->sortable(),
                TextColumn::make('medico.name')
                    ->label('Profesional')
                    ->searchable(),
                TextColumn::make('estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoPaciente $state): string => self::estados()[$state->value])
                    ->color(fn (EstadoPaciente $state): string => match ($state) {
                        EstadoPaciente::Activo => 'success',
                        EstadoPaciente::Pendiente => 'info',
                        EstadoPaciente::Inactivo => 'gray',
                    }),
                TextColumn::make('tratamientos_count')
                    ->label('Medicamentos')
                    ->counts(['tratamientos' => fn (Builder $query) => $query->where('activo', true)])
                    ->alignCenter(),
                TextColumn::make('ultima_actividad_at')
                    ->label('Última actividad')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i')
                    ->placeholder('Nunca')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Código creado')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')->options(self::estados()),
                SelectFilter::make('centro_id')
                    ->label('Centro')
                    ->relationship('centro', 'nombre'),
                SelectFilter::make('medico_id')
                    ->label('Profesional')
                    ->relationship('medico', 'name', fn (Builder $query) => $query->where('rol', Rol::Medico)),
            ])
            ->recordActions([
                Action::make('ficha')
                    ->label('Ficha clínica')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Paciente $record): string => route('clinico.pacientes.show', ['paciente' => $record->codigo]))
                    ->openUrlInNewTab()
                    ->visible(fn (Paciente $record): bool => $record->estado !== EstadoPaciente::Pendiente),
                ActionGroup::make([
                    Action::make('reasignar')
                        ->label('Cambiar profesional')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->fillForm(fn (Paciente $record): array => ['medico_id' => $record->medico_id])
                        ->schema(fn (Paciente $record): array => [
                            Select::make('medico_id')
                                ->label('Profesional responsable')
                                ->helperText('Solo profesionales del mismo centro: el código del paciente depende del centro.')
                                ->options(self::medicosDe($record->centro_id))
                                ->required()
                                ->native(false),
                        ])
                        ->action(fn (Paciente $record, array $data) => $record->update(['medico_id' => $data['medico_id']]))
                        ->successNotificationTitle('Profesional cambiado'),
                    Action::make('desactivar')
                        ->label('Desactivar')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(fn (Paciente $record): bool => $record->estado !== EstadoPaciente::Inactivo)
                        ->requiresConfirmation()
                        ->modalDescription('Pierde el acceso desde su móvil, deja de recibir avisos y no se generan tomas nuevas. Su historial se conserva.')
                        ->action(fn (Paciente $record, ActivacionPaciente $activacion) => $activacion->desactivar($record))
                        ->successNotificationTitle('Paciente desactivado'),
                    Action::make('reactivar')
                        ->label('Reactivar')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('success')
                        ->visible(fn (Paciente $record): bool => $record->estado === EstadoPaciente::Inactivo)
                        ->requiresConfirmation()
                        ->modalDescription('Si ya había vinculado un móvil, tendrá que volver a entrar con su código y PIN.')
                        ->action(fn (Paciente $record, ActivacionPaciente $activacion) => $activacion->reactivar($record))
                        ->successNotificationTitle('Paciente reactivado'),
                ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return [
            EstadoPaciente::Pendiente->value => 'Pendiente de registro',
            EstadoPaciente::Activo->value => 'Activo',
            EstadoPaciente::Inactivo->value => 'Desactivado',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function medicosDe(mixed $centroId): array
    {
        if (blank($centroId)) {
            return [];
        }

        return User::query()
            ->where('rol', Rol::Medico)
            ->where('centro_id', $centroId)
            ->whereNull('bloqueado_at')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * La política del panel clínico solo deja crear pacientes a los médicos; en la
     * administración el superadministrador también genera códigos para cualquier centro.
     */
    public static function canCreate(): bool
    {
        return auth()->user()?->esSuperadmin() ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPacientes::route('/'),
            'create' => CreatePaciente::route('/create'),
        ];
    }
}
