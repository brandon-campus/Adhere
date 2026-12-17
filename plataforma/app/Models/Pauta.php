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
     * Frecuencia para el paciente: "cada 24 h", "cada 12 h", "cada 8 h". Si las tomas no están repartidas
     * a lo largo del día, o no es a diario, "2 veces al día": decir "cada 12 h" sería incorrecto.
     */
    public function frecuencia(): string
    {
        $intervalo = $this->intervaloEnHoras();

        return $intervalo !== null
            ? __('cada :horas h', ['horas' => $intervalo])
            : trans_choice(':count vez al día|:count veces al día', count($this->horas ?? []));
    }

    private function intervaloEnHoras(): ?int
    {
        $tomas = count($this->horas ?? []);

        if (count($this->dias) < 7 || $tomas === 0 || 24 % $tomas !== 0) {
            return null;
        }

        $intervalo = intdiv(24, $tomas);

        if ($this->porMomentos()) {
            // Mañana y noche son cada 12 h; mañana y tarde, o tarde y noche, no.
            return $tomas === 2 && ! isset($this->momentos['manana'], $this->momentos['noche']) ? null : $intervalo;
        }

        // Horas libres: se admite una diferencia de hasta 2 horas.
        $minutos = collect($this->horas)->map(fn (string $h): int => (int) substr($h, 0, 2) * 60 + (int) substr($h, 3, 2))->sort()->values();
        $repartidas = $minutos->every(fn (int $m, int $i): bool => abs(($minutos->get($i + 1) ?? $minutos->first() + 1440) - $m - $intervalo * 60) <= 120);

        return $repartidas ? $intervalo : null;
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
