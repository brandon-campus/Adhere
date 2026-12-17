<?php

namespace App\Models;

use App\Enums\FormaFarmaceutica;
use Database\Factories\TratamientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['paciente_id', 'farmaco_id', 'concentracion', 'forma_farmaceutica', 'nombre_comercial', 'cantidad', 'unidad', 'inventario', 'pauta_propuesta', 'activo', 'seguimiento_app'])]
class Tratamiento extends Model
{
    /** @use HasFactory<TratamientoFactory> */
    use HasFactory;

    /**
     * "Seguimiento en la app" encendido por defecto (como en la base de datos).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'seguimiento_app' => true,
    ];

    /**
     * Medicamentos en curso que el paciente ve en su app (con "Seguimiento en la app" encendido).
     *
     * @param  Builder<Tratamiento>  $query
     */
    #[Scope]
    protected function enSeguimiento(Builder $query): void
    {
        $query->where('activo', true)->where('seguimiento_app', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'forma_farmaceutica' => FormaFarmaceutica::class,
            'cantidad' => 'decimal:2',
            'inventario' => 'integer',
            'pauta_propuesta' => 'array',
            'activo' => 'boolean',
            'seguimiento_app' => 'boolean',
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
     * farmaco
     *
     * @return BelongsTo<Farmaco, $this>
     */
    public function farmaco(): BelongsTo
    {
        return $this->belongsTo(Farmaco::class);
    }

    /**
     * pautas
     *
     * @return HasMany<Pauta, $this>
     */
    public function pautas(): HasMany
    {
        return $this->hasMany(Pauta::class);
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

    /**
     * Pauta vigente (las anteriores se conservan como histórico).
     *
     * @return HasOne<Pauta, $this>
     */
    public function pautaVigente(): HasOne
    {
        return $this->hasOne(Pauta::class)->whereNull('reemplazada_at')->latestOfMany();
    }

    /**
     * Lo indicó el profesional (pauta Mañana · Tarde · Noche o a demanda): el paciente solo cambia las horas.
     */
    public function indicadoPorProfesional(): bool
    {
        return (bool) ($this->pautaVigente?->porMomentos() || $this->pautaVigente?->a_demanda);
    }

    /**
     * Dosis del fármaco para este paciente ("20 mg"); si no se indicó, la de la biblioteca.
     */
    public function concentracionVigente(): ?string
    {
        return filled($this->concentracion) ? $this->concentracion : $this->farmaco?->concentracion;
    }

    /**
     * "Enalapril 20 mg".
     */
    public function nombreConDosis(): string
    {
        return trim($this->farmaco->nombre_comercial.' '.$this->concentracionVigente());
    }

    /**
     * Forma farmacéutica y nombre comercial, si se indicaron: "Comprimido · Renitec".
     */
    public function formaYMarca(): string
    {
        return collect([$this->forma_farmaceutica?->etiqueta(), $this->nombre_comercial])->filter()->join(' · ');
    }

    /**
     * Cantidad por toma con su unidad, traducida: "1 comprimido", "1,5 cápsulas".
     */
    public function dosis(?float $cantidad = null): string
    {
        $cantidad ??= (float) $this->cantidad;
        $unidades = [
            'comprimido' => [__('comprimido'), __('comprimidos')],
            'capsula' => [__('cápsula'), __('cápsulas')],
            'ml' => ['ml', 'ml'],
            'gota' => [__('gota'), __('gotas')],
            'sobre' => [__('sobre'), __('sobres')],
        ];
        [$singular, $plural] = $unidades[$this->unidad] ?? [$this->unidad, $this->unidad];
        $numero = rtrim(rtrim(number_format($cantidad, 2, ',', ''), '0'), ',');

        return $numero.' '.($cantidad == 1 ? $singular : $plural);
    }
}
