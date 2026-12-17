<?php

namespace App\Models;

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use Database\Factories\TomaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['tratamiento_id', 'pauta_id', 'programada_para', 'cantidad', 'a_demanda', 'extra', 'estado', 'registrada_en', 'registrada_por_type', 'registrada_por_id', 'origen', 'notificada_at'])]
class Toma extends Model
{
    /** @use HasFactory<TomaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'programada_para' => 'datetime',
            'cantidad' => 'decimal:2',
            'a_demanda' => 'boolean',
            'extra' => 'boolean',
            'registrada_en' => 'datetime',
            'estado' => EstadoToma::class,
            'origen' => OrigenToma::class,
            'notificada_at' => 'datetime',
        ];
    }

    /**
     * Unidades de esta toma: las de su momento (pauta por momentos) o, si no tiene, las del tratamiento.
     */
    public function unidades(): float
    {
        return (float) ($this->cantidad ?? $this->tratamiento->cantidad);
    }

    /**
     * Si el paciente todavía no ha dicho si la tomó (pendiente o vencida sin registro).
     */
    public function sinRespuesta(): bool
    {
        return in_array($this->estado, [EstadoToma::Pendiente, EstadoToma::SinRegistro], true);
    }

    /**
     * Dosis de esta toma para mostrar, p. ej. "1 comprimido".
     */
    public function dosis(): string
    {
        return $this->tratamiento->dosis($this->unidades());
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
     * pauta
     *
     * @return BelongsTo<Pauta, $this>
     */
    public function pauta(): BelongsTo
    {
        return $this->belongsTo(Pauta::class);
    }

    /**
     * Quién registró la toma: paciente o, en Fase 2, cuidador.
     *
     * @return MorphTo<Model, $this>
     */
    public function registradaPor(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Motivos reportados al marcar "No la tomé".
     *
     * @return HasMany<TomaBarrera, $this>
     */
    public function reportesBarrera(): HasMany
    {
        return $this->hasMany(TomaBarrera::class);
    }
}
