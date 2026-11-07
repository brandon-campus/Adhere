<?php

namespace App\Models;

use Database\Factories\ConversacionAsistenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('conversaciones_asistente')]
#[Fillable(['paciente_id'])]
class ConversacionAsistente extends Model
{
    /** @use HasFactory<ConversacionAsistenteFactory> */
    use HasFactory;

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
     * mensajes
     *
     * @return HasMany<MensajeAsistente, $this>
     */
    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeAsistente::class, 'conversacion_id');
    }
}
