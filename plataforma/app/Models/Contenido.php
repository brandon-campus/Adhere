<?php

namespace App\Models;

use App\Enums\TipoContenido;
use Database\Factories\ContenidoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * Contenido de "Mi enfermedad": vídeo, texto u audio.
 */
#[Fillable(['enfermedad_id', 'tipo', 'titulo', 'cuerpo', 'url', 'orden', 'activo'])]
class Contenido extends Model
{
    /** @use HasFactory<ContenidoFactory> */
    use HasFactory, HasTranslations;

    /**
     * Campos traducibles (es, ca, en).
     *
     * @var list<string>
     */
    public array $translatable = ['titulo', 'cuerpo', 'url'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoContenido::class,
            'activo' => 'boolean',
        ];
    }

    /**
     * enfermedad
     *
     * @return BelongsTo<Enfermedad, $this>
     */
    public function enfermedad(): BelongsTo
    {
        return $this->belongsTo(Enfermedad::class);
    }
}
