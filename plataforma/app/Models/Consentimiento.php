<?php

namespace App\Models;

use Database\Factories\ConsentimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['paciente_id', 'aviso_legal_id', 'aceptado_at'])]
class Consentimiento extends Model
{
    /** @use HasFactory<ConsentimientoFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aceptado_at' => 'datetime',
        ];
    }

    /**
     * paciente
     *
     * @return BelongsTo<Paciente, $this>
     */
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    /**
     * avisoLegal
     *
     * @return BelongsTo<AvisoLegal, $this>
     */
    public function avisoLegal(): BelongsTo
    {
        return $this->belongsTo(AvisoLegal::class);
    }
}
