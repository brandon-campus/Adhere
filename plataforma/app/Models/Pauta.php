<?php

namespace App\Models;

use App\Support\Momentos;
use Database\Factories\PautaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Horario de un tratamiento. No se edita: al cambiar se reemplaza por una nueva para conservar el histórico.
 * - Por momentos (indicada por el profesional): `momentos` = {manana: {cantidad, hora}, ...} con los momentos
 *   que llevan dosis; la hora la elige el paciente. `horas` guarda esas mismas horas, ordenadas.
 * - Por horas (configurada por el paciente): `momentos` = null y cada hora lleva la cantidad del tratamiento.
 * - A demanda (sin pauta fija, p. ej. inhaladores): sin horas ni momentos; no genera tomas programadas.
 */
#[Fillable(['tratamiento_id', 'horas', 'momentos', 'horas_por_confirmar', 'a_demanda', 'dias', 'inicio', 'fin', 'duracion_valor', 'duracion_unidad', 'reemplazada_at'])]
class Pauta extends Model
{
    /** @use HasFactory<PautaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'horas' => 'array',
            'momentos' => 'array',
            'horas_por_confirmar' => 'boolean',
            'a_demanda' => 'boolean',
            'dias' => 'array',
            'inicio' => 'date',
            'fin' => 'date',
            'duracion_valor' => 'integer',
            'reemplazada_at' => 'datetime',
        ];
    }

    public function porMomentos(): bool
    {
        return ! empty($this->momentos);
    }

    /**
     * Unidades por momento: las de la pauta por momentos o, en una pauta por horas, derivadas de sus horas.
     *
     * @return array{manana: float, tarde: float, noche: float}
     */
    public function cantidadesPorMomento(): array
    {
        return $this->porMomentos()
            ? Momentos::normalizar($this->momentos)
            : Momentos::desdeHoras($this->horas ?? [], (float) $this->tratamiento?->cantidad);
    }

    /**
     * Forma corta "1-0-1", o "A demanda".
     */
    public function corta(): string
    {
        if ($this->a_demanda) {
            return __('A demanda');
        }

        return Momentos::corta($this->cantidadesPorMomento());
    }

    /**
     * Unidades que se toman en un día con toma.
     */
    public function unidadesPorDia(): float
    {
        return array_sum($this->cantidadesPorMomento());
    }

    /**
     * tratamiento
     *
     * @return BelongsTo<Tratamiento, $this>
     */
    public function tratamiento(): BelongsTo
    {
        return $this->belongsTo(Tratamiento::class);
    }

    /**
     * tomas
     *
     * @return HasMany<Toma, $this>
     */
    public function tomas(): HasMany
    {
        return $this->hasMany(Toma::class);
    }
}
