<?php

namespace App\Models;

use App\Enums\TipoContenido;
use Database\Factories\ContenidoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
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

    /**
     * Icono de Lucide según el tipo o, en los textos, según la pregunta (título en castellano).
     * Los consejos van sin icono.
     */
    public function icono(): ?string
    {
        if ($this->tipo === TipoContenido::Video) {
            return 'play';
        }

        if ($this->tipo === TipoContenido::Audio) {
            return 'headphones';
        }

        $titulo = $this->tituloNormalizado();

        return match (true) {
            $this->esConsejos() => null,
            str_contains($titulo, 'importante') => 'lightbulb',
            str_contains($titulo, 'cuerpo') || str_contains($titulo, 'dana') => 'person-standing',
            str_contains($titulo, 'que es') => 'circle-help',
            default => 'heart-pulse',
        };
    }

    /**
     * Si es el apartado "Consejos", que se muestra como una lista de puntos desplegables.
     */
    public function esConsejos(): bool
    {
        return $this->tipo === TipoContenido::Texto && str_starts_with($this->tituloNormalizado(), 'consejo');
    }

    /**
     * Puntos del texto: un párrafo por punto. "Título: explicación" se divide para mostrar
     * el título y desplegar la explicación; la línea "Fuente: …" va aparte.
     *
     * @return array{puntos: list<array{titulo: string, texto: string}>, fuente: string|null}
     */
    public function puntos(): array
    {
        $puntos = [];
        $fuente = null;

        foreach (preg_split('/\R\s*\R/u', trim((string) $this->cuerpo)) as $parrafo) {
            $parrafo = trim($parrafo);

            if ($parrafo === '') {
                continue;
            }

            if (preg_match('/^(fuente|font|source)\s*:/iu', $parrafo)) {
                $fuente = $parrafo;
            } elseif (preg_match('/^([^:\n]{2,80}):\s*(.+)$/su', $parrafo, $partes)) {
                $puntos[] = ['titulo' => trim($partes[1]), 'texto' => trim($partes[2])];
            } elseif (mb_strlen($parrafo) <= 80) {
                $puntos[] = ['titulo' => rtrim($parrafo, '. '), 'texto' => ''];
            } else {
                $puntos[] = ['titulo' => '', 'texto' => $parrafo];
            }
        }

        return ['puntos' => $puntos, 'fuente' => $fuente];
    }

    /**
     * Título en castellano, en minúsculas y sin acentos, para reconocer la pregunta en cualquier idioma.
     */
    private function tituloNormalizado(): string
    {
        return Str::lower(Str::ascii((string) $this->getTranslation('titulo', 'es', false)));
    }
}
