<?php

namespace App\Models;

use Database\Factories\SolicitudEliminacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('solicitudes_eliminacion')]
#[Fillable(['paciente_id', 'codigo_paciente', 'estado', 'procesada_at', 'procesada_por'])]
class SolicitudEliminacion extends Model
{
    /** @use HasFactory<SolicitudEliminacionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'procesada_at' => 'datetime',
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
     * procesador
     *
     * @return BelongsTo<User, $this>
     */
    public function procesador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procesada_por');
    }
}
