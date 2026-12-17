<?php

namespace App\Models;

use App\Enums\EstadoPaciente;
use App\Enums\Rol;
use App\Enums\TipoNotificacion;
use Database\Factories\PacienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

/**
 * Paciente seudonimizado: se identifica solo por su código. El nombre vive únicamente en el dispositivo (PRD §4.1).
 */
#[Fillable(['codigo', 'centro_id', 'medico_id', 'estado', 'tamano_letra', 'idioma', 'tipo_notificacion', 'pin_hash', 'debe_cambiar_pin', 'telefono', 'dispositivo_token_hash', 'vinculado_at', 'ultima_actividad_at', 'desactivado_at'])]
#[Hidden(['pin_hash', 'dispositivo_token_hash', 'telefono'])]
class Paciente extends Authenticatable
{
    /** @use HasFactory<PacienteFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoPaciente::class,
            'tipo_notificacion' => TipoNotificacion::class,
            'tamano_letra' => 'integer',
            'pin_hash' => 'hashed',
            'debe_cambiar_pin' => 'boolean',
            'telefono' => 'encrypted',
            'vinculado_at' => 'datetime',
            'ultima_actividad_at' => 'datetime',
            'desactivado_at' => 'datetime',
        ];
    }

    /**
     * centro
     *
     * @return BelongsTo<Centro, $this>
     */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Profesional responsable.
     *
     * @return BelongsTo<User, $this>
     */
    public function medico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    /**
     * enfermedades
     *
     * @return BelongsToMany<Enfermedad, $this>
     */
    public function enfermedades(): BelongsToMany
    {
        return $this->belongsToMany(Enfermedad::class, 'paciente_enfermedad');
    }

    /**
     * tratamientos
     *
     * @return HasMany<Tratamiento, $this>
     */
    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class);
    }

    /**
     * Suplementos que dice tomar (solo el nombre).
     *
     * @return HasMany<Suplemento, $this>
     */
    public function suplementos(): HasMany
    {
        return $this->hasMany(Suplemento::class);
    }

    /**
     * Todas las tomas del paciente, de cualquiera de sus tratamientos.
     *
     * @return HasManyThrough<Toma, Tratamiento, $this>
     */
    public function tomas(): HasManyThrough
    {
        return $this->hasManyThrough(Toma::class, Tratamiento::class);
    }

    /**
     * consentimientos
     *
     * @return HasMany<Consentimiento, $this>
     */
    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class);
    }

    /**
     * alertas
     *
     * @return HasMany<Alerta, $this>
     */
    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    /**
     * intervenciones
     *
     * @return HasMany<Intervencion, $this>
     */
    public function intervenciones(): HasMany
    {
        return $this->hasMany(Intervencion::class);
    }

    /**
     * Barreras que el asistente detectó en las conversaciones del paciente.
     *
     * @return HasMany<BarreraDetectada, $this>
     */
    public function barrerasDetectadas(): HasMany
    {
        return $this->hasMany(BarreraDetectada::class);
    }

    /**
     * notasClinicas
     *
     * @return HasMany<NotaClinica, $this>
     */
    public function notasClinicas(): HasMany
    {
        return $this->hasMany(NotaClinica::class);
    }

    /**
     * Su única conversación con el asistente (puede no existir si nunca escribió).
     *
     * @return HasOne<ConversacionAsistente, $this>
     */
    public function conversacion(): HasOne
    {
        return $this->hasOne(ConversacionAsistente::class);
    }

    /**
     * El paciente se autentica con el token de su dispositivo o con código + PIN; no usa "remember me".
     */
    public function getAuthPassword(): string
    {
        return (string) $this->pin_hash;
    }

    /**
     * Desactiva el token "remember me" (la tabla no tiene esa columna).
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * Pacientes que un profesional puede ver: el superadministrador ve todos;
     * el médico, solo los de su centro vinculados a él (PRD §3).
     *
     * @param  Builder<Paciente>  $query
     */
    #[Scope]
    protected function visiblesPara(Builder $query, User $user): void
    {
        if ($user->rol === Rol::Superadmin) {
            return;
        }

        $query->where('centro_id', $user->centro_id)->where('medico_id', $user->id);
    }

    /**
     * Pacientes en seguimiento (vinculados y no desactivados).
     *
     * @param  Builder<Paciente>  $query
     */
    #[Scope]
    protected function activos(Builder $query): void
    {
        $query->where('estado', EstadoPaciente::Activo);
    }
}
