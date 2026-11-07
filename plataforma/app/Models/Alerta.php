<?php

namespace App\Models;

use App\Enums\TipoAlerta;
use Database\Factories\AlertaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['paciente_id', 'tipo', 'clave', 'detalle', 'revisada_at', 'revisada_por'])]
class Alerta extends Model
{
    /** @use HasFactory<AlertaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAlerta::class,
            'detalle' => 'array',
            'revisada_at' => 'datetime',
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
     * revisor
     *
     * @return BelongsTo<User, $this>
     */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisada_por');
    }
}
