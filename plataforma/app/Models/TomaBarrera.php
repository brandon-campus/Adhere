<?php

namespace App\Models;

use Database\Factories\TomaBarreraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Barrera reportada en una toma. barrera_id null = "Otro motivo" con texto libre.
 */
#[Table('toma_barrera')]
#[Fillable(['toma_id', 'barrera_id', 'texto_libre'])]
class TomaBarrera extends Model
{
    /** @use HasFactory<TomaBarreraFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'texto_libre' => 'encrypted',
        ];
    }

    /**
     * toma
     *
     * @return BelongsTo<Toma, $this>
     */
    public function toma(): BelongsTo
    {
        return $this->belongsTo(Toma::class);
    }

    /**
     * barrera
     *
     * @return BelongsTo<Barrera, $this>
     */
    public function barrera(): BelongsTo
    {
        return $this->belongsTo(Barrera::class);
    }
}
