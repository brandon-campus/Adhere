<?php

namespace App\Models;

use Database\Factories\MensajeAsistenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('mensajes_asistente')]
#[Fillable(['conversacion_id', 'rol', 'contenido', 'fuentes', 'derivacion_urgencia'])]
class MensajeAsistente extends Model
{
    /** @use HasFactory<MensajeAsistenteFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contenido' => 'encrypted',
            'fuentes' => 'array',
            'derivacion_urgencia' => 'boolean',
        ];
    }

    /**
     * conversacion
     *
     * @return BelongsTo<ConversacionAsistente, $this>
     */
    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(ConversacionAsistente::class, 'conversacion_id');
    }
}
