<?php

namespace App\Models;

use App\Enums\DimensionOms;
use Database\Factories\BarreraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Motivo por el que no se toma la medicación, agrupado por dimensión OMS.
 */
#[Fillable(['slug', 'dimension_oms', 'texto', 'recomendacion', 'sugerencia_medico', 'en_vista_simple', 'orden', 'activa'])]
class Barrera extends Model
{
    /** @use HasFactory<BarreraFactory> */
    use HasFactory, HasTranslations;

    /**
     * Campos traducibles (es, ca, en).
     *
     * @var list<string>
     */
    public array $translatable = ['texto', 'recomendacion', 'sugerencia_medico'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dimension_oms' => DimensionOms::class,
            'en_vista_simple' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    /**
     * reportes
     *
     * @return HasMany<TomaBarrera, $this>
     */
    public function reportes(): HasMany
    {
        return $this->hasMany(TomaBarrera::class);
    }
}
