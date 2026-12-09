<?php

namespace App\Models;

use App\Enums\EstadoBarreraDetectada;
use Database\Factories\BarreraDetectadaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Barrera de adherencia que el asistente detectó en lo que escribió el paciente.
 * No guarda la frase del paciente: solo la clasificación, el medicamento y la recomendación.
 */
#[Table('barreras_detectadas')]
#[Fillable(['paciente_id', 'mensaje_asistente_id', 'tratamiento_id', 'barrera_id', 'dimension', 'subbarrera', 'recomendacion', 'estado'])]
class BarreraDetectada extends Model
{
    /** @use HasFactory<BarreraDetectadaFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoBarreraDetectada::class,
        ];
    }

    /**
     * @return BelongsTo<Paciente, $this>
     */
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    /**
     * @return BelongsTo<Tratamiento, $this>
     */
    public function tratamiento(): BelongsTo
    {
        return $this->belongsTo(Tratamiento::class);
    }

    /**
     * Barrera del catálogo con la que coincide (null si no coincide: hay que revisarla).
     *
     * @return BelongsTo<Barrera, $this>
     */
    public function barrera(): BelongsTo
    {
        return $this->belongsTo(Barrera::class);
    }

    /**
     * @return BelongsTo<MensajeAsistente, $this>
     */
    public function mensaje(): BelongsTo
    {
        return $this->belongsTo(MensajeAsistente::class, 'mensaje_asistente_id');
    }
}
