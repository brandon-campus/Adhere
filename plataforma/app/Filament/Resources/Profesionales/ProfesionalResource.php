<?php

namespace App\Filament\Resources\Profesionales;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Filament\Resources\Profesionales\Pages\CreateProfesional;
use App\Filament\Resources\Profesionales\Pages\EditProfesional;
use App\Filament\Resources\Profesionales\Pages\ListProfesionales;
use App\Http\Controllers\Clinico\ImpresionController;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Services\InvitacionesProfesional;
use App\Support\Correo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class ProfesionalResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'profesional';

    protected static ?string $pluralModelLabel = 'profesionales';

    protected static ?string $slug = 'profesionales';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del profesional')
                ->description(fn (string $operation): ?string => $operation === 'create'
                    ? 'Se genera una contraseña temporal que verás una sola vez. Deberá cambiarla en su primer acceso.'
                    : null)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre y apellidos')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Correo electrónico')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    Select::make('rol')
                        ->options(self::roles())
                        ->default(Rol::Medico->value)
                        ->required()
                        ->live()
                        ->native(false)
                        ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                        ->helperText('El superadministrador accede solo a esta administración. El administrador de centro llega en la Fase 2.'),
                    Select::make('profesion')
                        ->label('Profesión')
                        ->options(collect(Profesion::cases())->mapWithKeys(fn (Profesion $profesion): array => [$profesion->value => $profesion->etiqueta()])->all())
                        ->required()
                        ->visible(fn (Get $get): bool => self::valorRol($get('rol')) === Rol::Medico)
                        ->native(false)
                        ->helperText('Es informativa: no cambia lo que puede hacer en el panel.'),
                    Select::make('centro_id')
                        ->label('Centro')
                        ->options(fn (): array => Centro::query()->where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all())
                        ->required(fn (Get $get): bool => self::valorRol($get('rol')) !== Rol::Superadmin)
                        ->visible(fn (Get $get): bool => self::valorRol($get('rol')) !== Rol::Superadmin)
                        ->native(false)
                        ->disabled(fn (?User $record): bool => $record?->pacientes()->exists() ?? false)
                        ->helperText(fn (?User $record): ?string => $record?->pacientes()->exists()
                            ? 'Tiene pacientes asignados: para cambiarlo de centro, reasígnalos primero (acción «Dar de baja»).'
                            : null),
                    // Solo al crear y si la app tiene correo configurado.
                    Toggle::make('enviar_invitacion')
                        ->label('Enviar invitación por correo')
                        ->helperText('Recibirá un enlace de un solo uso (72 h) para crear su contraseña. La contraseña temporal se sigue mostrando para imprimirla si la prefieres.')
                        ->default(true)
                        ->dehydrated()
                        ->visible(fn (string $operation): bool => $operation === 'create' && Correo::disponible())
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('rol')
                    ->badge()
                    ->formatStateUsing(fn (Rol $state): string => $state->etiqueta())
                    ->color(fn (Rol $state): string => $state === Rol::Superadmin ? 'primary' : 'gray'),
                TextColumn::make('profesion')
                    ->label('Profesión')
                    ->formatStateUsing(fn (Profesion $state): string => $state->etiqueta())
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('centro.nombre')
                    ->label('Centro')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('pacientes_count')
                    ->label('Pacientes')
                    ->counts('pacientes')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('estado')
                    ->state(fn (User $record): string => match (true) {
                        $record->trashed() => 'Dado de baja',
                        $record->estaBloqueado() => 'Bloqueado',
                        $record->debe_cambiar_password => 'Primer acceso pendiente',
                        default => 'Activo',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Activo' => 'success',
                        'Primer acceso pendiente' => 'info',
                        'Bloqueado' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('rol')->options(self::roles()),
                SelectFilter::make('centro_id')
                    ->label('Centro')
                    ->relationship('centro', 'nombre'),
                TernaryFilter::make('bloqueado')
                    ->label('Bloqueado')
                    ->nullable()
                    ->attribute('bloqueado_at'),
                TrashedFilter::make()
                    ->label('Bajas')
                    ->placeholder('Sin las bajas')
                    ->trueLabel('Con las bajas')
                    ->falseLabel('Solo las bajas'),
            ])
            ->recordActions([
                EditAction::make()->hidden(fn (User $record): bool => $record->trashed()),
                ActionGroup::make([
                    Action::make('restablecerPassword')
                        ->label('Nueva contraseña temporal')
                        ->icon(Heroicon::OutlinedKey)
                        ->requiresConfirmation()
                        ->modalDescription('La contraseña actual deja de funcionar. Deberá cambiar la nueva en su próximo acceso. Podrás imprimirla.')
                        ->action(function (User $record): void {
                            self::notificarPassword($record, self::asignarPasswordTemporal($record));
                        }),
                    // Solo si la app tiene correo configurado (no con los mailers "log"/"array").
                    Action::make('enviarInvitacion')
                        ->label('Enviar invitación por correo')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->visible(fn (User $record): bool => Correo::disponible() && ! $record->estaBloqueado())
                        ->requiresConfirmation()
                        ->modalDescription(fn (User $record): string => 'Recibirá en '.$record->email.' un enlace para crear su contraseña. Sirve una sola vez y caduca en 72 horas. Su contraseña actual sigue funcionando hasta que cree la nueva.')
                        ->action(fn (User $record) => self::enviarInvitacion($record)),
                    Action::make('bloquear')
                        ->label('Bloquear acceso')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('warning')
                        ->visible(fn (User $record): bool => ! $record->estaBloqueado() && ! $record->is(auth()->user()))
                        ->requiresConfirmation()
                        ->modalDescription('No podrá entrar y, si tiene una sesión abierta, se cerrará en su siguiente acción. Sus pacientes siguen asignados.')
                        ->action(fn (User $record) => $record->update(['bloqueado_at' => now()]))
                        ->successNotificationTitle('Acceso bloqueado'),
                    Action::make('desbloquear')
                        ->label('Desbloquear acceso')
                        ->icon(Heroicon::OutlinedLockOpen)
                        ->color('success')
                        ->visible(fn (User $record): bool => $record->estaBloqueado())
                        ->action(fn (User $record) => $record->update(['bloqueado_at' => null]))
                        ->successNotificationTitle('Acceso desbloqueado'),
                    Action::make('baja')
                        ->label('Dar de baja')
                        ->icon(Heroicon::OutlinedUserMinus)
                        ->color('danger')
                        ->visible(fn (User $record): bool => ! $record->is(auth()->user()))
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => "Dar de baja a {$record->name}")
                        ->modalDescription('Pierde el acceso. Su historial (intervenciones, notas, auditoría) se conserva y la baja se puede deshacer.')
                        ->schema(fn (User $record): array => $record->pacientes()->exists() ? [
                            Select::make('nuevo_medico_id')
                                ->label('Reasignar sus '.$record->pacientes()->count().' pacientes a')
                                ->options(fn (): array => User::query()
                                    ->where('rol', Rol::Medico)
                                    ->where('centro_id', $record->centro_id)
                                    ->whereNull('bloqueado_at')
                                    ->whereKeyNot($record->getKey())
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->helperText('Profesionales activos del mismo centro.')
                                ->required()
                                ->native(false),
                        ] : [])
                        ->action(function (User $record, array $data): void {
                            DB::transaction(function () use ($record, $data): void {
                                if (isset($data['nuevo_medico_id'])) {
                                    Paciente::query()->where('medico_id', $record->id)->update(['medico_id' => $data['nuevo_medico_id']]);
                                }

                                $record->delete();
                            });
                        })
                        ->successNotificationTitle('Profesional dado de baja'),
                    RestoreAction::make()
                        ->label('Reactivar')
                        ->successNotificationTitle('Profesional reactivado'),
                ]),
            ]);
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * @return array<string, string>
     */
    public static function roles(): array
    {
        return collect(Rol::cases())->mapWithKeys(fn (Rol $rol): array => [$rol->value => $rol->etiqueta()])->all();
    }

    /**
     * Genera y guarda una contraseña temporal (debe cambiarse en el primer acceso).
     */
    public static function asignarPasswordTemporal(User $usuario): string
    {
        $password = self::generarPassword();

        $usuario->forceFill([
            'password' => $password,
            'debe_cambiar_password' => true,
            'remember_token' => null,
        ])->save();

        return $password;
    }

    /**
     * 16 caracteres con letras y números (cumple la política: mínimo 12, letras y números).
     */
    public static function generarPassword(): string
    {
        do {
            $password = Str::password(16, symbols: false);
        } while (! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    public static function notificarPassword(User $usuario, string $password): void
    {
        Notification::make()
            ->success()
            ->title('Contraseña temporal de '.e($usuario->name))
            ->body('Entrégala por un canal seguro: no se volverá a mostrar.<br><br><strong style="font-family: monospace; font-size: 1.1em; user-select: all;">'.e($password).'</strong><br><br>Acceso: '.e(route('clinico.login')))
            ->actions([
                // Hoja con nombre, enlace, usuario, contraseña y aviso de cambiarla (disponible unos minutos).
                Action::make('imprimir')
                    ->label('Imprimir')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->button()
                    ->url(ImpresionController::prepararCredenciales($usuario, $password), shouldOpenInNewTab: true),
            ])
            ->persistent()
            ->send();
    }

    /**
     * Envía la invitación por correo (enlace de un solo uso, 72 h) para que cree su contraseña.
     */
    public static function enviarInvitacion(User $usuario): void
    {
        app(InvitacionesProfesional::class)->enviar($usuario);

        Notification::make()
            ->success()
            ->title('Invitación enviada a '.$usuario->email)
            ->body('El enlace sirve una sola vez y caduca en 72 horas.')
            ->send();
    }

    private static function valorRol(mixed $rol): ?Rol
    {
        return $rol instanceof Rol ? $rol : Rol::tryFrom((string) $rol);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProfesionales::route('/'),
            'create' => CreateProfesional::route('/create'),
            'edit' => EditProfesional::route('/{record}/edit'),
        ];
    }
}
