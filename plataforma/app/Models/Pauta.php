<?php

namespace App\Models;

use Database\Factories\PautaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Horario de un tratamiento. No se edita: al cambiar se reemplaza por una nueva para conservar el histórico.
 */
#[Fillable(['tratamiento_id', 'horas', 'dias', 'inicio', 'fin', 'duracion_valor', 'duracion_unidad', 'reemplazada_at'])]
class Pauta extends Model
{
    /** @use HasFactory<PautaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'horas' => 'array',
            'dias' => 'array',
            'inicio' => 'date',
            'fin' => 'date',
            'duracion_valor' => 'integer',
            'reemplazada_at' => 'datetime',
        ];
    }

    /**
     * tratamiento
     *
     * @return BelongsTo<Tratamiento, $this>
     */
    public function tratamiento(): BelongsTo
    {
        return $this->belongsTo(Tratamiento::class);
    }

    /**
     * tomas
     *
     * @return HasMany<Toma, $this>
     */
    public function tomas(): HasMany
    {
        return $this->hasMany(Toma::class);
    }
}
