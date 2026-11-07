<?php

namespace App\Models;

use Database\Factories\AvisoLegalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Table('avisos_legales')]
#[Fillable(['version', 'contenido', 'publicado_at'])]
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
     * Versión vigente: la última publicada.
     */
    public static function vigente(): ?self
    {
        return static::query()->whereNotNull('publicado_at')->latest('publicado_at')->first();
    }
}
