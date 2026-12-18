<?php

use App\Enums\EstadoPaciente;
use App\Enums\FormaFarmaceutica;
use App\Models\Centro;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->centro = Centro::factory()->create(['codigo' => 'TGN']);
    $this->medico = User::factory()->medico()->for($this->centro)->create();
    $this->paciente = Paciente::factory()->pendiente()->for($this->centro)->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-100']);
});

/**
 * @return array<string, mixed>
 */
function medicamentoIndicado(Farmaco $farmaco, array $cambios = []): array
{
    return [
        'farmaco_id' => $farmaco->id,
        'concentracion' => '20 mg',
        'unidad' => 'comprimido',
        'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 1],
        'dias' => [1, 2, 3, 4, 5, 6, 7],
        'duracion_unidad' => 'indefinido',
        ...$cambios,
    ];
}

it('sends the doctor to fill in the treatment when they choose to load it', function () {
    actingAs($this->medico)->post(route('clinico.pacientes.store'), ['codigo' => 'PAC-TGN-200', 'carga' => 'medico'])
        ->assertRedirect(route('clinico.pacientes.tratamiento.edit', 'PAC-TGN-200'));

    actingAs($this->medico)->post(route('clinico.pacientes.store'), ['codigo' => 'PAC-TGN-201', 'carga' => 'paciente'])
        ->assertRedirect(route('clinico.pacientes.anadido', 'PAC-TGN-201'));
});

it('saves the diseases and a morning-afternoon-night 1-0-1 schedule for the patient to confirm', function () {
    $enfermedad = Enfermedad::factory()->create();
    $farmaco = Farmaco::factory()->create();

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'enfermedades' => [$enfermedad->id],
        'tratamientos' => [medicamentoIndicado($farmaco, ['duracion_unidad' => 'meses', 'duracion_valor' => 3])],
    ])->assertRedirect(route('clinico.pacientes.anadido', $this->paciente));

    $tratamiento = $this->paciente->tratamientos()->sole();

    expect($this->paciente->enfermedades()->pluck('enfermedades.id')->all())->toBe([$enfermedad->id])
        ->and($tratamiento->farmaco_id)->toBe($farmaco->id)
        ->and($tratamiento->pautas()->count())->toBe(0)
        ->and($tratamiento->pauta_propuesta)->toEqual([
            'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 1],
            'dias' => [1, 2, 3, 4, 5, 6, 7],
            'duracion_unidad' => 'meses',
            'duracion_valor' => 3,
        ])
        ->and($tratamiento->pauta_propuesta)->not->toHaveKey('horas');

    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))->assertSee('1-0-1');
});

it('shows the patient added screen with the credentials and the treatment summary', function () {
    $enfermedad = Enfermedad::factory()->create(['nombre' => '[DEMO] Hipertensión']);
    $farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Enalapril']);

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'enfermedades' => [$enfermedad->id],
        'tratamientos' => [medicamentoIndicado($farmaco)],
    ]);

    actingAs($this->medico)->get(route('clinico.pacientes.anadido', $this->paciente))
        ->assertOk()
        ->assertSee(__('Paciente añadido'))
        ->assertSee('PAC-TGN-100')
        ->assertSee(route('paciente.bienvenida'))
        ->assertSee(route('clinico.impresion.registro-paciente', $this->paciente), false)
        ->assertSee(__('Copiar'))
        ->assertSee(__('Compartir'))
        ->assertSee('[DEMO] Hipertensión')
        ->assertViewHas('iniciales', fn ($iniciales) => $iniciales->sole()['nombre'] === '[DEMO] Enalapril'
            && $iniciales->sole()['concentracion'] === '20 mg'
            && $iniciales->sole()['momentos'] == ['manana' => 1, 'tarde' => 0, 'noche' => 1]);
});

it('says the treatment was saved when the doctor edits an existing indication', function () {
    $farmaco = Farmaco::factory()->create();
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), ['tratamientos' => [medicamentoIndicado($farmaco)]]);

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), ['tratamientos' => [medicamentoIndicado($farmaco)]])
        ->assertSessionHas('tratamiento_actualizado', true);
});

it('sends to the patient record once the patient has signed up, and hides it from other doctors', function () {
    $otro = User::factory()->medico()->for($this->centro)->create();
    actingAs($otro)->get(route('clinico.pacientes.anadido', $this->paciente))->assertForbidden();

    $this->paciente->update(['estado' => EstadoPaciente::Activo]);
    actingAs($this->medico)->get(route('clinico.pacientes.anadido', $this->paciente))
        ->assertRedirect(route('clinico.pacientes.show', $this->paciente));
});

it('accepts half units and requires at least one dose in the day', function () {
    $farmaco = Farmaco::factory()->create();

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'tratamientos' => [medicamentoIndicado($farmaco, ['momentos' => ['manana' => 0, 'tarde' => 0, 'noche' => 0]])],
    ])->assertSessionHasErrors('tratamientos.0.momentos');

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'tratamientos' => [medicamentoIndicado($farmaco, ['momentos' => ['manana' => 0.3, 'tarde' => 0, 'noche' => 1]])],
    ])->assertSessionHasErrors('tratamientos.0.momentos.manana');

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'tratamientos' => [medicamentoIndicado($farmaco, ['momentos' => ['manana' => 0.5, 'tarde' => 0, 'noche' => 2]])],
    ])->assertSessionHasNoErrors();

    expect($this->paciente->tratamientos()->sole()->pauta_propuesta['momentos'])->toEqual(['manana' => 0.5, 'tarde' => 0, 'noche' => 2]);
});

it('replaces the previous indication and allows leaving it empty for the patient', function () {
    $farmaco = Farmaco::factory()->create();
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), ['tratamientos' => [medicamentoIndicado($farmaco)]]);

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [])->assertRedirect();

    expect($this->paciente->tratamientos()->count())->toBe(0);
});

it('shows the saved indication when editing it again', function () {
    $farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Indicado']);
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), ['tratamientos' => [medicamentoIndicado($farmaco)]]);

    actingAs($this->medico)->get(route('clinico.pacientes.tratamiento.edit', $this->paciente))
        ->assertOk()
        ->assertSee(__('Unidades en cada momento del día (0, 0,5, 1, 2…). La hora la elige el paciente.'))
        ->assertViewHas('iniciales', fn ($iniciales) => $iniciales->sole()['momentos'] == ['manana' => 1, 'tarde' => 0, 'noche' => 1])
        ->assertSee(__('Revisar y guardar'));

    actingAs($this->medico)->get(route('clinico.pacientes.index'))->assertSee(__('Editar tratamiento indicado'));
});

it('saves the dose, form and brand of each medication and shows them in the record', function () {
    $farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Indicado', 'concentracion' => null]);

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'tratamientos' => [medicamentoIndicado($farmaco, ['concentracion' => '5 mg', 'forma_farmaceutica' => 'capsula', 'nombre_comercial' => '[DEMO] Marca'])],
    ])->assertSessionHasNoErrors();

    expect($this->paciente->tratamientos()->sole())
        ->concentracion->toBe('5 mg')
        ->forma_farmaceutica->toBe(FormaFarmaceutica::Capsula)
        ->nombre_comercial->toBe('[DEMO] Marca');

    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))
        ->assertSeeInOrder(['[DEMO] Indicado 5 mg', FormaFarmaceutica::Capsula->etiqueta(), '[DEMO] Marca']);
});

it('requires a dose with a number and a known form', function (array $cambios, string $campo) {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), [
        'tratamientos' => [medicamentoIndicado(Farmaco::factory()->create(), $cambios)],
    ])->assertSessionHasErrors("tratamientos.0.{$campo}");

    expect($this->paciente->tratamientos()->count())->toBe(0);
})->with([
    'no dose' => [['concentracion' => ''], 'concentracion'],
    'dose without a number' => [['concentracion' => 'mg'], 'concentracion'],
    'unknown form' => [['forma_farmaceutica' => 'inventada'], 'forma_farmaceutica'],
]);

it('rejects drugs outside the library and duplicated drugs', function (array $tratamientos) {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $this->paciente), ['tratamientos' => $tratamientos])
        ->assertSessionHasErrors();

    expect($this->paciente->tratamientos()->count())->toBe(0);
})->with([
    'no drug chosen' => fn () => [medicamentoIndicado(Farmaco::factory()->make(['id' => null]))],
    'pending review drug' => fn () => [medicamentoIndicado(Farmaco::factory()->create(['pendiente_revision' => true]))],
    'duplicated' => function () {
        $farmaco = Farmaco::factory()->create();

        return [medicamentoIndicado($farmaco), medicamentoIndicado($farmaco)];
    },
]);

it('only lets the patient own doctor edit it, and only before the patient signs up', function () {
    actingAs(User::factory()->medico()->for($this->centro)->create())
        ->get(route('clinico.pacientes.tratamiento.edit', $this->paciente))->assertForbidden();

    $activo = Paciente::factory()->for($this->centro)->for($this->medico, 'medico')->create();

    actingAs($this->medico)->get(route('clinico.pacientes.tratamiento.edit', $activo))->assertForbidden();
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $activo), [])->assertForbidden();
});
