<?php

namespace App\Models;

use Database\Factories\GuiaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Guía oficial (PDF) que alimenta al asistente.
 */
#[Fillable(['titulo', 'archivo', 'idioma', 'activa', 'indexada_at'])]
class Guia extends Model
{
    /** @use HasFactory<GuiaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'indexada_at' => 'datetime',
        ];
    }

    /**
     * fragmentos
     *
     * @return HasMany<GuiaFragmento, $this>
     */
    public function fragmentos(): HasMany
    {
        return $this->hasMany(GuiaFragmento::class);
    }
}
