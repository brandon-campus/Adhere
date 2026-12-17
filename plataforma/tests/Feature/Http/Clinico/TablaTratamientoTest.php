<?php

use App\Enums\EstadoToma;
use App\Models\Centro;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\AdherenciaService;
use App\Services\MaterializadorDeTomas;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->travelTo('2026-11-10 12:00:00');
    $this->centro = Centro::factory()->create(['codigo' => 'TGN']);
    $this->medico = User::factory()->medico()->for($this->centro)->create();
    $this->paciente = Paciente::factory()->for($this->centro)->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-700']);

    // Medicamento en curso 1-0-0 con historial (una tomada y una no tomada) y tomas futuras.
    $farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Seguidina', 'concentracion' => null]);
    $this->tratamiento = Tratamiento::factory()->for($this->paciente)->for($farmaco)->create(['cantidad' => 1, 'unidad' => 'comprimido']);
    $this->pauta = Pauta::factory()->for($this->tratamiento)->create([
        'horas' => ['09:00'], 'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '09:00']], 'inicio' => '2026-11-01',
    ]);
    $this->tomada = Toma::factory()->tomada()->for($this->tratamiento)->create(['pauta_id' => $this->pauta->id, 'programada_para' => '2026-11-09 09:00:00']);
    $this->noTomada = Toma::factory()->noTomada()->for($this->tratamiento)->create(['pauta_id' => $this->pauta->id, 'programada_para' => '2026-11-08 09:00:00']);
    app(MaterializadorDeTomas::class)->materializar($this->pauta, now(), now()->addDays(7)->endOfDay());
});

function tomasFuturas(Tratamiento $tratamiento): int
{
    return $tratamiento->tomas()->where('estado', EstadoToma::Pendiente)->where('programada_para', '>', now())->count();
}

it('turns off app tracking: hidden from the patient, no more doses and out of adherence, still visible to the doctor', function () {
    expect(tomasFuturas($this->tratamiento))->toBe(7);

    actingAs($this->medico)->patch(route('clinico.pacientes.medicamentos.seguimiento', [$this->paciente, $this->tratamiento]), ['seguimiento_app' => 0])
        ->assertRedirect(route('clinico.pacientes.show', $this->paciente));

    expect($this->tratamiento->fresh()->seguimiento_app)->toBeFalse()
        ->and(tomasFuturas($this->tratamiento))->toBe(0)
        ->and(app(MaterializadorDeTomas::class)->materializarHorizonte())->toBe(0);

    // No cuenta para la adherencia (ni para el semáforo).
    $adherencia = app(AdherenciaService::class);
    [$desde, $hasta] = $adherencia->periodoActual();
    expect($adherencia->porTratamiento([$this->tratamiento->id], $desde, $hasta)[$this->tratamiento->id]['total'])->toBe(0);

    // El paciente deja de verlo en la app (sin el mensaje de confirmación del médico en la sesión).
    $this->flushSession();
    comoPaciente($this->paciente)->get(route('paciente.tratamiento'))
        ->assertOk()
        ->assertDontSee('[DEMO] Seguidina');

    // El profesional lo sigue viendo en la tabla, con el interruptor apagado.
    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))
        ->assertOk()
        ->assertSeeInOrder([__('Detalle de medicación'), '[DEMO] Seguidina', __('Desactivado en la app'), '1-0-0']);
});

it('turns app tracking back on and generates the doses again from now', function () {
    $this->tratamiento->update(['seguimiento_app' => false]);
    $this->tratamiento->tomas()->where('estado', EstadoToma::Pendiente)->where('programada_para', '>', now())->delete();

    actingAs($this->medico)->patch(route('clinico.pacientes.medicamentos.seguimiento', [$this->paciente, $this->tratamiento]), ['seguimiento_app' => 1])
        ->assertRedirect(route('clinico.pacientes.show', $this->paciente));

    expect($this->tratamiento->fresh()->seguimiento_app)->toBeTrue()
        ->and(tomasFuturas($this->tratamiento))->toBeGreaterThan(0);

    comoPaciente($this->paciente)->get(route('paciente.tratamiento'))
        ->assertSee('[DEMO] Seguidina');
});

it('turns app tracking off from the edit form without changing the schedule', function () {
    actingAs($this->medico)->get(route('clinico.pacientes.medicamentos.edit', [$this->paciente, $this->tratamiento]))
        ->assertOk()
        ->assertSee(__('Activado en la app del paciente'));

    actingAs($this->medico)->put(route('clinico.pacientes.medicamentos.update', [$this->paciente, $this->tratamiento]), [
        'seguimiento_app' => 0,
        'tratamientos' => [[
            'tratamiento_id' => $this->tratamiento->id, 'unidad' => 'comprimido', 'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 0],
            'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
        ]],
    ])->assertSessionHasNoErrors()
        ->assertSessionHas('estado', __(':medicamento actualizado. El paciente verá los cambios en su app.', ['medicamento' => '[DEMO] Seguidina']));

    expect($this->tratamiento->fresh()->seguimiento_app)->toBeFalse()
        ->and($this->tratamiento->fresh()->pautaVigente->id)->toBe($this->pauta->id)
        ->and(tomasFuturas($this->tratamiento))->toBe(0);
});

it('removes a medication after confirming, suspending it and keeping its history', function () {
    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))
        ->assertSee(__('Añadir medicamento'))
        ->assertSee(route('clinico.pacientes.medicamentos.destroy', [$this->paciente, $this->tratamiento]), false)
        ->assertSee(__('¿Eliminar :medicamento del tratamiento? Se conserva su historial y dejan de generarse sus tomas.', ['medicamento' => '[DEMO] Seguidina']), false);

    actingAs($this->medico)->delete(route('clinico.pacientes.medicamentos.destroy', [$this->paciente, $this->tratamiento]))
        ->assertRedirect(route('clinico.pacientes.show', $this->paciente));

    $tratamiento = $this->tratamiento->fresh();

    expect($tratamiento)->not->toBeNull()
        ->and($tratamiento->activo)->toBeFalse()
        ->and($this->pauta->fresh()->reemplazada_at)->not->toBeNull()
        // El historial se conserva; solo se eliminan las tomas futuras pendientes.
        ->and($this->tomada->fresh()?->estado)->toBe(EstadoToma::Tomada)
        ->and($this->noTomada->fresh()?->estado)->toBe(EstadoToma::NoTomada)
        ->and(tomasFuturas($tratamiento))->toBe(0);
});

it('does not let another doctor change the treatment of someone else\'s patient', function () {
    $otro = User::factory()->medico()->for($this->centro)->create();

    actingAs($otro)->delete(route('clinico.pacientes.medicamentos.destroy', [$this->paciente, $this->tratamiento]))->assertForbidden();
    actingAs($otro)->patch(route('clinico.pacientes.medicamentos.seguimiento', [$this->paciente, $this->tratamiento]), ['seguimiento_app' => 0])->assertForbidden();

    expect($this->tratamiento->fresh()->activo)->toBeTrue()
        ->and($this->tratamiento->fresh()->seguimiento_app)->toBeTrue();
});
