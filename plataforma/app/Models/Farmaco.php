<?php

namespace App\Models;

use Database\Factories\FarmacoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Biblioteca de fármacos con información verificada (cargada desde administración).
 */
#[Fillable(['nombre_comercial', 'principio_activo', 'concentracion', 'unidades', 'para_que_sirve', 'si_no_lo_tomo', 'como_se_administra', 'efectos_secundarios', 'otras_formas', 'dosis_olvidada', 'fuente', 'revisado_at', 'pendiente_revision', 'activo'])]
class Farmaco extends Model
{
    /** @use HasFactory<FarmacoFactory> */
    use HasFactory, HasTranslations;

    /**
     * Campos traducibles (es, ca, en).
     *
     * @var list<string>
     */
    public array $translatable = ['para_que_sirve', 'si_no_lo_tomo', 'como_se_administra', 'efectos_secundarios', 'otras_formas', 'dosis_olvidada'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unidades' => 'array',
            'revisado_at' => 'date',
            'pendiente_revision' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /**
     * enfermedades
     *
     * @return BelongsToMany<Enfermedad, $this>
     */
    public function enfermedades(): BelongsToMany
    {
        return $this->belongsToMany(Enfermedad::class, 'farmaco_enfermedad');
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
}
