<?php

namespace App\Models;

use App\Enums\OrigenIntervencion;
use Database\Factories\IntervencionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Intervención sobre el paciente: registrada manualmente por el profesional (con autor)
 * o propuesta por el asistente de Adhere en una conversación (sin autor, con medicamento si se identifica).
 */
#[Table('intervenciones')]
#[Fillable(['paciente_id', 'origen', 'tratamiento_id', 'user_id', 'fecha', 'texto'])]
class Intervencion extends Model
{
    /** @use HasFactory<IntervencionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'origen' => 'profesional',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origen' => OrigenIntervencion::class,
            'fecha' => 'date',
            'texto' => 'encrypted',
        ];
    }

    /**
     * Solo las del profesional.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deProfesional(Builder $query): void
    {
        $query->where('origen', OrigenIntervencion::Profesional);
    }

    /**
     * Solo las del asistente de Adhere.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deAsistente(Builder $query): void
    {
        $query->where('origen', OrigenIntervencion::Asistente);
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
     * Medicamento al que se refiere (solo las del asistente, si se identificó).
     *
     * @return BelongsTo<Tratamiento, $this>
     */
    public function tratamiento(): BelongsTo
    {
        return $this->belongsTo(Tratamiento::class);
    }

    /**
     * autor (null en las del asistente)
     *
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
