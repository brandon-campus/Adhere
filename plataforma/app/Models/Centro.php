<?php

namespace App\Models;

use Database\Factories\CentroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hospital o centro de salud. Todo dato clínico pertenece a un centro.
 */
#[Fillable(['nombre', 'codigo', 'activo'])]
class Centro extends Model
{
    /** @use HasFactory<CentroFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * profesionales
     *
     * @return HasMany<User, $this>
     */
    public function profesionales(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * pacientes
     *
     * @return HasMany<Paciente, $this>
     */
    public function pacientes(): HasMany
    {
        return $this->hasMany(Paciente::class);
    }
}
