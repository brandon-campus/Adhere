<?php

namespace App\Models;

use App\Enums\Profesion;
use App\Enums\Rol;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Personal: superadministrador, médico/enfermería y (Fase 2) administrador de centro.
 */
#[Fillable(['centro_id', 'rol', 'profesion', 'name', 'email', 'password', 'debe_cambiar_password', 'bloqueado_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => Rol::class,
            'profesion' => Profesion::class,
            'debe_cambiar_password' => 'boolean',
            'bloqueado_at' => 'datetime',
        ];
    }

    /**
     * Centro al que pertenece el profesional (null para el superadministrador).
     *
     * @return BelongsTo<Centro, $this>
     */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Pacientes de los que es responsable.
     *
     * @return HasMany<Paciente, $this>
     */
    public function pacientes(): HasMany
    {
        return $this->hasMany(Paciente::class, 'medico_id');
    }

    public function esSuperadmin(): bool
    {
        return $this->rol === Rol::Superadmin;
    }

    public function esMedico(): bool
    {
        return $this->rol === Rol::Medico;
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_at !== null;
    }

    /**
     * La administración (Filament) es solo para el superadministrador.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->esSuperadmin() && ! $this->estaBloqueado();
    }
}
