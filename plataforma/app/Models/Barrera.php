<?php

namespace App\Models;

use App\Enums\DimensionOms;
use App\Enums\MenuBarrera;
use App\Enums\TipoNoAdherencia;
use Database\Factories\BarreraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Spatie\Translatable\HasTranslations;

/**
 * Motivo por el que no se toma la medicación, agrupado por dimensión OMS.
 */
#[Fillable(['slug', 'codigo', 'nombre', 'dimension_oms', 'tipo_no_adherencia', 'texto', 'recomendacion', 'sugerencia_medico', 'frases_ejemplo', 'palabras_clave', 'menu', 'orden', 'activa'])]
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
            'tipo_no_adherencia' => TipoNoAdherencia::class,
            'menu' => MenuBarrera::class,
            'activa' => 'boolean',
        ];
    }

    /**
     * Nombre para el profesional: el clínico o, si no tiene, el texto que ve el paciente.
     */
    public function nombreClinico(): string
    {
        return filled($this->nombre) ? $this->nombre : (string) $this->texto;
    }

    /**
     * Motivos activos que se ofrecen al paciente, agrupados por la lista en la que aparecen.
     *
     * @return Collection<string, EloquentCollection<int, Barrera>>
     */
    public static function opcionesPaciente(): Collection
    {
        return self::query()
            ->where('activa', true)
            ->whereNotNull('menu')
            ->orderBy('orden')
            ->get()
            ->groupBy(fn (Barrera $barrera): string => $barrera->menu->value);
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
