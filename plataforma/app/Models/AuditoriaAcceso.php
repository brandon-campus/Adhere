<?php

namespace App\Models;

use Database\Factories\AuditoriaAccesoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Acceso de un profesional a la ficha de un paciente (PRD §4.6). Solo se inserta, nunca se edita.
 */
#[Table('auditoria_accesos')]
#[Fillable(['user_id', 'paciente_id', 'accion', 'detalle', 'ip'])]
class AuditoriaAcceso extends Model
{
    /** @use HasFactory<AuditoriaAccesoFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'detalle' => 'array',
        ];
    }

    /**
     * usuario
     *
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
}
