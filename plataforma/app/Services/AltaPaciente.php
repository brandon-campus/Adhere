<?php

namespace App\Services;

use App\Enums\EstadoPaciente;
use App\Enums\TipoAlerta;
use App\Models\Paciente;
use Illuminate\Support\Facades\DB;

/**
 * Cierra el onboarding: activa el código, guarda consentimiento, enfermedades,
 * preferencias y medicación, genera las tomas y vincula el dispositivo.
 */
class AltaPaciente
{
    public function __construct(
        private PlanTratamientos $plan,
        private DispositivoPaciente $dispositivo,
        private TratamientoIndicado $indicado,
    ) {}

    /**
     * @param  array{aviso_legal_id: int, aceptado_at: string, pin_hash: string, telefono?: string|null, enfermedades: list<int>}  $perfil
     * @param  array{tamano_letra: int, tipo_notificacion: string, tratamientos: list<array{farmaco_id?: int|null, nombre_libre?: string|null, cantidad: float|string, unidad: string, horas: list<string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}>, suplementos?: list<string|null>|null}  $configuracion
     */
    public function completar(Paciente $paciente, array $perfil, array $configuracion): Paciente
    {
        DB::transaction(function () use ($paciente, $perfil, $configuracion): void {
            $paciente->update([
                'estado' => EstadoPaciente::Activo,
                'vinculado_at' => now(),
                'pin_hash' => $perfil['pin_hash'],
                'telefono' => $perfil['telefono'] ?? null,
                'tamano_letra' => $configuracion['tamano_letra'],
                'tipo_notificacion' => $configuracion['tipo_notificacion'],
                'idioma' => app()->getLocale(),
            ]);

            $paciente->enfermedades()->sync($perfil['enfermedades']);
            $paciente->consentimientos()->create([
                'aviso_legal_id' => $perfil['aviso_legal_id'],
                'aceptado_at' => $perfil['aceptado_at'],
            ]);

            // La medicación indicada por el profesional se mostró en el formulario: se reemplaza por la enviada
            // y, si el paciente añadió algo, se avisa al profesional con el detalle.
            $propuesta = $this->indicado->propuesta($paciente);

            if ($propuesta->isNotEmpty() && ($cambios = $this->indicado->cambios($propuesta, $configuracion['tratamientos'])) !== []) {
                $paciente->alertas()->updateOrCreate(
                    ['clave' => 'cambios-registro'],
                    ['tipo' => TipoAlerta::CambiosRegistro, 'detalle' => ['cambios' => $cambios], 'revisada_at' => null, 'revisada_por' => null],
                );
            }

            $paciente->tratamientos()->whereDoesntHave('pautas')->delete();

            foreach ($configuracion['tratamientos'] as $datos) {
                // La dosis, la forma y la marca las fija el profesional: se toman de lo indicado, no del formulario.
                $farmacoId = filled($datos['farmaco_id'] ?? null) ? (int) $datos['farmaco_id'] : null;
                $indicado = $farmacoId !== null ? $propuesta->firstWhere('farmaco_id', $farmacoId) : null;

                $this->plan->crear($paciente, [
                    ...$datos,
                    'concentracion' => $indicado?->concentracion,
                    'forma_farmaceutica' => $indicado?->forma_farmaceutica,
                    'nombre_comercial' => $indicado?->nombre_comercial,
                ]);
            }

            foreach (array_filter($configuracion['suplementos'] ?? [], filled(...)) as $nombre) {
                $paciente->suplementos()->create(['nombre' => $nombre]);
            }
        });

        $this->dispositivo->vincular($paciente);

        return $paciente;
    }
}
