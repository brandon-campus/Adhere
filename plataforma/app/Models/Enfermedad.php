<?php

namespace App\Models;

use Database\Factories\EnfermedadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Table('enfermedades')]
#[Fillable(['slug', 'nombre', 'activa', 'orden'])]
class Enfermedad extends Model
{
    /** @use HasFactory<EnfermedadFactory> */
    use HasFactory, HasTranslations;

    /**
     * Campos traducibles (es, ca, en).
     *
     * @var list<string>
     */
    public array $translatable = ['nombre'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    /**
     * farmacos
     *
     * @return BelongsToMany<Farmaco, $this>
     */
    public function farmacos(): BelongsToMany
    {
        return $this->belongsToMany(Farmaco::class, 'farmaco_enfermedad');
    }

    /**
     * contenidos
     *
     * @return HasMany<Contenido, $this>
     */
    public function contenidos(): HasMany
    {
        return $this->hasMany(Contenido::class);
    }

    /**
     * Enfermedades habilitadas para el piloto.
     *
     * @param  Builder<Enfermedad>  $query
     */
    #[Scope]
    protected function activas(Builder $query): void
    {
        $query->where('activa', true)->orderBy('orden');
    }
}
