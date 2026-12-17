<?php

use App\Enums\EstadoToma;
use App\Enums\TipoNotificacion;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\SolicitudEliminacion;
use App\Models\Toma;
use App\Models\Tratamiento;

it('shows the patient code and never a name field sent to the server', function () {
    $paciente = Paciente::factory()->create();

    comoPaciente($paciente)->get(route('paciente.perfil'))
        ->assertOk()
        ->assertSee($paciente->codigo)
        ->assertDontSee('name="nombre"', false);
});

it('updates the patient diseases', function () {
    $paciente = Paciente::factory()->create();
    $enfermedad = Enfermedad::factory()->create();

    comoPaciente($paciente)->put(route('paciente.perfil.datos'), ['enfermedades' => [$enfermedad->id]])
        ->assertRedirect(route('paciente.perfil'));

    expect($paciente->enfermedades()->pluck('enfermedades.id')->all())->toBe([$enfermedad->id]);
});

it('saves the settings and applies the language', function () {
    $paciente = Paciente::factory()->create();
    $cliente = comoPaciente($paciente);

    $cliente->put(route('paciente.perfil.ajustes'), [
        'tipo_notificacion' => 'diaria', 'idioma' => 'ca', 'tamano_letra' => 20,
    ])->assertRedirect(route('paciente.perfil'));

    expect($paciente->fresh())
        ->tipo_notificacion->toBe(TipoNotificacion::Diaria)
        ->idioma->toBe('ca')
        ->tamano_letra->toBe(20);

    $cliente->get(route('paciente.inicio'))->assertSee('lang="ca"', false)->assertSee('Registra una presa');
});

it('rejects a language that is not offered', function () {
    comoPaciente(Paciente::factory()->create())
        ->put(route('paciente.perfil.ajustes'), ['tipo_notificacion' => 'toma', 'idioma' => 'fr', 'tamano_letra' => 16])
        ->assertSessionHasErrors('idioma');
});

it('adds a medication with a default daily schedule', function () {
    $this->travelTo('2026-11-12 06:00:00');
    $paciente = Paciente::factory()->create();
    $farmaco = Farmaco::factory()->create();

    $respuesta = comoPaciente($paciente)->post(route('paciente.perfil.tratamientos.store'), ['farmaco_id' => $farmaco->id]);

    $tratamiento = $paciente->tratamientos()->first();
    $respuesta->assertRedirect(route('paciente.tratamiento', ['t' => $tratamiento->id]));
    expect($tratamiento->pautaVigente->horas)->toBe(['08:00'])
        ->and($tratamiento->tomas()->where('estado', EstadoToma::Pendiente)->count())->toBe(8);
});

it('does not add the same medication twice', function () {
    $tratamiento = Tratamiento::factory()->create();

    comoPaciente($tratamiento->paciente)
        ->post(route('paciente.perfil.tratamientos.store'), ['farmaco_id' => $tratamiento->farmaco_id])
        ->assertSessionHasErrors(['farmaco_id' => __('Ya tienes este medicamento.')]);
});

it('removes a medication, keeps its history and deletes its future doses', function () {
    $paciente = Paciente::factory()->create();
    $quedan = Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();
    $quitado = Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();
    $historial = Toma::factory()->tomada()->for($quitado)->create(['programada_para' => now()->subDay()]);
    $futura = Toma::factory()->for($quitado)->create(['programada_para' => now()->addDay()]);

    comoPaciente($paciente)->delete(route('paciente.perfil.tratamientos.destroy', $quitado))->assertRedirect(route('paciente.perfil'));

    expect($quitado->fresh()->activo)->toBeFalse()
        ->and(Toma::find($historial->id))->not->toBeNull()
        ->and(Toma::find($futura->id))->toBeNull()
        ->and($quedan->fresh()->activo)->toBeTrue();
});

it('does not let the patient remove what the doctor indicated', function () {
    $paciente = Paciente::factory()->create();
    Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();
    $indicado = Tratamiento::factory()->for($paciente)
        ->has(Pauta::factory()->state(['horas' => ['09:00'], 'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '09:00']]]))->create();
    $cliente = comoPaciente($paciente);

    $cliente->get(route('paciente.perfil'))->assertDontSee(route('paciente.perfil.tratamientos.destroy', $indicado), false);
    $cliente->delete(route('paciente.perfil.tratamientos.destroy', $indicado))->assertRedirect(route('paciente.perfil'))->assertSessionHas('aviso');

    expect($indicado->fresh()->activo)->toBeTrue();
});

it('keeps at least one active medication', function () {
    $tratamiento = Tratamiento::factory()->has(Pauta::factory())->create();

    comoPaciente($tratamiento->paciente)->delete(route('paciente.perfil.tratamientos.destroy', $tratamiento))
        ->assertSessionHas('aviso', __('Debes tener al menos un medicamento.'));

    expect($tratamiento->fresh()->activo)->toBeTrue();
});

it('hides other patients medication from removal', function () {
    $ajeno = Tratamiento::factory()->create();

    comoPaciente(Paciente::factory()->create())->delete(route('paciente.perfil.tratamientos.destroy', $ajeno))->assertNotFound();
});

it('creates a single pending data deletion request', function () {
    $paciente = Paciente::factory()->create();
    $cliente = comoPaciente($paciente);

    $cliente->post(route('paciente.perfil.eliminacion'))->assertRedirect(route('paciente.perfil'));
    $cliente->post(route('paciente.perfil.eliminacion'));

    expect(SolicitudEliminacion::query()->where('paciente_id', $paciente->id)->get())
        ->toHaveCount(1)
        ->first()->codigo_paciente->toBe($paciente->codigo);
});
