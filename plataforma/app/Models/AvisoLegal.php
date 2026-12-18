<?php

namespace App\Models;

use App\Enums\TipoDocumentoLegal;
use Database\Factories\AvisoLegalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Versión de un texto legal: aviso legal o política de privacidad.
 */
#[Table('avisos_legales')]
#[Fillable(['tipo', 'version', 'contenido', 'publicado_at'])]
class AvisoLegal extends Model
{
    /** @use HasFactory<AvisoLegalFactory> */
    use HasFactory, HasTranslations;

    /**
     * Campos traducibles (es, ca, en).
     *
     * @var list<string>
     */
    public array $translatable = ['contenido'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoDocumentoLegal::class,
            'publicado_at' => 'datetime',
        ];
    }

    /**
     * consentimientos
     *
     * @return HasMany<Consentimiento, $this>
     */
    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class);
    }

    /**
     * Versión vigente de un documento: la última publicada.
     */
    public static function vigente(TipoDocumentoLegal $tipo): ?self
    {
        return static::query()
            ->where('tipo', $tipo)
            ->whereNotNull('publicado_at')
            ->latest('publicado_at')
            ->latest('id')
            ->first();
    }

    /**
     * Si el texto, en algún idioma, conserva notas "[PENDIENTE: …]" sin resolver. Así no se puede publicar.
     */
    public function tienePendientes(): bool
    {
        return collect($this->getTranslations('contenido'))->contains(fn (?string $texto): bool => str_contains((string) $texto, '[PENDIENTE'));
    }
}
