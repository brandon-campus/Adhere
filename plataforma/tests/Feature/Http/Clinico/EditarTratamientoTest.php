<?php

use App\Enums\EstadoToma;
use App\Models\AuditoriaAcceso;
use App\Models\Centro;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\EdicionTratamientoClinico;
use App\Services\MaterializadorDeTomas;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->travelTo('2026-11-10 12:00:00');
    $this->centro = Centro::factory()->create(['codigo' => 'TGN']);
    $this->medico = User::factory()->medico()->for($this->centro)->create();
    $this->paciente = Paciente::factory()->for($this->centro)->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-500']);

    // Medicamento en curso: 1-0-1 a las 08:00 y 21:00 elegidas por el paciente, con historial.
    $this->tratamiento = Tratamiento::factory()->for($this->paciente)->create(['cantidad' => 1, 'unidad' => 'comprimido']);
    $this->pauta = Pauta::factory()->for($this->tratamiento)->create([
        'horas' => ['08:00', '21:00'],
        'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '08:00'], 'noche' => ['cantidad' => 1, 'hora' => '21:00']],
        'inicio' => '2026-11-01',
    ]);
    $this->tomada = Toma::factory()->tomada()->for($this->tratamiento)->create(['pauta_id' => $this->pauta->id, 'programada_para' => '2026-11-10 08:00:00']);
    $this->noTomada = Toma::factory()->noTomada()->for($this->tratamiento)->create(['pauta_id' => $this->pauta->id, 'programada_para' => '2026-11-09 21:00:00']);
    app(MaterializadorDeTomas::class)->materializar($this->pauta, now(), now()->addDays(7)->endOfDay());
});

/**
 * La fila del formulario para el medicamento en curso, con cambios.
 *
 * @return array<string, mixed>
 */
function filaEnCurso(Tratamiento $tratamiento, array $cambios = []): array
{
    return [
        'tratamiento_id' => $tratamiento->id,
        'unidad' => 'comprimido',
        'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 1],
        'dias' => [1, 2, 3, 4, 5, 6, 7],
        'duracion_unidad' => 'indefinido',
        ...$cambios,
    ];
}

it('shows the edit button in the patient file only to their doctor', function () {
    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))
        ->assertSee(route('clinico.pacientes.medicamentos.create', $this->paciente), false)
        ->assertSee(route('clinico.pacientes.medicamentos.edit', [$this->paciente, $this->tratamiento]), false);

    actingAs($this->medico)->get(route('clinico.pacientes.tratamiento-actual.edit', $this->paciente))
        ->assertOk()
        ->assertViewHas('iniciales', fn ($iniciales) => $iniciales->sole()['tratamiento_id'] === $this->tratamiento->id
            && $iniciales->sole()['momentos'] == ['manana' => 1, 'tarde' => 0, 'noche' => 1]);
});

it('adds a medication with its morning-afternoon-night schedule; the patient will choose the time', function () {
    $nuevo = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Nuevina']);

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [
        filaEnCurso($this->tratamiento),
        ['farmaco_id' => $nuevo->id, 'concentracion' => '20 mg', 'unidad' => 'comprimido', 'momentos' => ['manana' => 0, 'tarde' => 0.5, 'noche' => 0], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'],
    ]])->assertRedirect(route('clinico.pacientes.show', $this->paciente));

    $anadido = $this->paciente->tratamientos()->where('farmaco_id', $nuevo->id)->sole();
    $pauta = $anadido->pautaVigente;

    expect($pauta->horas_por_confirmar)->toBeTrue()
        ->and($pauta->momentos)->toEqual(['tarde' => ['cantidad' => 0.5, 'hora' => '15:00']])
        ->and($anadido->tomas()->where('programada_para', '2026-11-10 15:00:00')->sole()->unidades())->toBe(0.5)
        // El medicamento en curso no cambió: sigue con su pauta.
        ->and($this->tratamiento->fresh()->pautaVigente->id)->toBe($this->pauta->id);

    $auditoria = AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->sole();

    expect($auditoria->user_id)->toBe($this->medico->id)
        ->and($auditoria->paciente_id)->toBe($this->paciente->id)
        ->and($auditoria->created_at)->not->toBeNull()
        ->and($auditoria->detalle)->toBe(['anadidos' => ['[DEMO] Nuevina'], 'modificados' => [], 'suspendidos' => []]);
});

it('changes the schedule of a medication keeping the history and the patient times', function () {
    $tomasPasadas = Toma::query()->where('tratamiento_id', $this->tratamiento->id)->where('programada_para', '<=', now())->count();

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [
        filaEnCurso($this->tratamiento, ['momentos' => ['manana' => 2, 'tarde' => 0, 'noche' => 1]]),
    ]])->assertRedirect();

    $pauta = $this->tratamiento->fresh()->pautaVigente;
    $mananaSiguiente = $this->tratamiento->tomas()->where('programada_para', '2026-11-11 08:00:00')->sole();

    expect($this->pauta->fresh()->reemplazada_at)->not->toBeNull()
        ->and($pauta->momentos)->toEqual(['manana' => ['cantidad' => 2, 'hora' => '08:00'], 'noche' => ['cantidad' => 1, 'hora' => '21:00']])
        ->and($pauta->horas_por_confirmar)->toBeFalse()
        ->and($mananaSiguiente->unidades())->toBe(2.0)
        ->and($mananaSiguiente->pauta_id)->toBe($pauta->id)
        // Lo registrado y lo pasado no se toca.
        ->and($this->tomada->fresh()->estado)->toBe(EstadoToma::Tomada)
        ->and($this->tomada->fresh()->pauta_id)->toBe($this->pauta->id)
        ->and($this->noTomada->fresh()->estado)->toBe(EstadoToma::NoTomada)
        ->and(Toma::query()->where('tratamiento_id', $this->tratamiento->id)->where('programada_para', '<=', now())->count())->toBe($tomasPasadas);

    expect(AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->sole()->detalle['modificados'][0]['medicamento'])
        ->toBe($this->tratamiento->farmaco->nombre_comercial);
});

it('changes the dose, form and brand without regenerating the doses', function () {
    $this->tratamiento->update(['concentracion' => '20 mg']);
    $tomas = Toma::query()->pluck('id')->sort()->values()->all();

    actingAs($this->medico)->put(route('clinico.pacientes.medicamentos.update', [$this->paciente, $this->tratamiento]), ['tratamientos' => [
        filaEnCurso($this->tratamiento, ['concentracion' => '5 mg', 'forma_farmaceutica' => 'comprimido', 'nombre_comercial' => '[DEMO] Marca']),
    ]])->assertSessionHasNoErrors()->assertRedirect(route('clinico.pacientes.show', $this->paciente));

    expect($this->tratamiento->fresh())
        ->concentracion->toBe('5 mg')
        ->nombre_comercial->toBe('[DEMO] Marca')
        ->and($this->tratamiento->fresh()->pautaVigente->id)->toBe($this->pauta->id)
        ->and(Toma::query()->pluck('id')->sort()->values()->all())->toBe($tomas);

    $cambio = AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->sole()->detalle['modificados'][0];
    expect($cambio['antes'])->toStartWith('20 mg · 1-0-1')
        ->and($cambio['despues'])->toStartWith('5 mg · Comprimido · [DEMO] Marca · 1-0-1');

    $this->flushSession();
    comoPaciente($this->paciente)->get(route('paciente.tratamiento'))->assertSee('5 mg · Comprimido · [DEMO] Marca');
});

it('asks the patient for the time of a new moment of the day', function () {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [
        filaEnCurso($this->tratamiento, ['momentos' => ['manana' => 1, 'tarde' => 1, 'noche' => 1]]),
    ]]);

    $pauta = $this->tratamiento->fresh()->pautaVigente;

    expect($pauta->horas_por_confirmar)->toBeTrue()
        ->and($pauta->momentos['tarde'])->toEqual(['cantidad' => 1, 'hora' => '15:00'])
        ->and($pauta->momentos['manana']['hora'])->toBe('08:00');

    comoPaciente($this->paciente)->get(route('paciente.inicio'))
        ->assertSee(__('Tu profesional ha actualizado :medicamento', ['medicamento' => $this->tratamiento->farmaco->nombre_comercial]))
        ->assertSee(route('paciente.tratamiento', ['t' => $this->tratamiento->id, 'alarmas' => 1]));
});

it('stops asking once the patient chooses the times', function () {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [
        filaEnCurso($this->tratamiento, ['momentos' => ['manana' => 1, 'tarde' => 1, 'noche' => 1]]),
    ]]);

    comoPaciente($this->paciente)->put(route('paciente.tratamientos.pauta', $this->tratamiento), [
        'horas_momentos' => ['manana' => '08:00', 'tarde' => '16:30', 'noche' => '21:00'],
        'dias' => [1, 2, 3, 4, 5, 6, 7],
        'duracion_unidad' => 'indefinido',
    ])->assertSessionHasNoErrors();

    expect($this->tratamiento->fresh()->pautaVigente->horas_por_confirmar)->toBeFalse()
        ->and($this->tratamiento->fresh()->pautaVigente->momentos['tarde']['hora'])->toBe('16:30');
});

it('suspends a medication without deleting it or its history', function () {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => []])
        ->assertRedirect();

    $tratamiento = $this->tratamiento->fresh();

    expect($tratamiento)->not->toBeNull()
        ->and($tratamiento->activo)->toBeFalse()
        ->and($tratamiento->tomas()->where('estado', EstadoToma::Pendiente)->where('programada_para', '>', now())->count())->toBe(0)
        ->and($this->tomada->fresh()->estado)->toBe(EstadoToma::Tomada)
        ->and($this->noTomada->fresh())->not->toBeNull()
        ->and(AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->sole()->detalle['suspendidos'])
        ->toBe([$tratamiento->farmaco->nombre_comercial]);
});

it('does not audit nor regenerate anything when nothing changes', function () {
    $tomas = Toma::query()->pluck('id')->sort()->values()->all();

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [filaEnCurso($this->tratamiento)]])
        ->assertSessionHas('estado', __('No había cambios en el tratamiento de :codigo.', ['codigo' => 'PAC-TGN-500']));

    expect(AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->count())->toBe(0)
        ->and(Toma::query()->pluck('id')->sort()->values()->all())->toBe($tomas);
});

it('rejects adding a medication the patient already takes', function () {
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => [
        filaEnCurso($this->tratamiento),
        ['farmaco_id' => $this->tratamiento->farmaco_id, 'unidad' => 'comprimido', 'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 0], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'],
    ]])->assertSessionHasErrors('tratamientos.1.farmaco_id');

    expect($this->paciente->tratamientos()->count())->toBe(1);
});

it('only lets the patient own doctor edit the treatment', function () {
    $otro = User::factory()->medico()->for($this->centro)->create();

    actingAs($otro)->get(route('clinico.pacientes.tratamiento-actual.edit', $this->paciente))->assertForbidden();
    actingAs($otro)->put(route('clinico.pacientes.tratamiento-actual.update', $this->paciente), ['tratamientos' => []])->assertForbidden();

    expect($this->tratamiento->fresh()->activo)->toBeTrue()
        ->and(AuditoriaAcceso::query()->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)->count())->toBe(0);
});

it('sends a patient pending sign-up to the indicated treatment instead', function () {
    $pendiente = Paciente::factory()->pendiente()->for($this->centro)->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-501']);

    actingAs($this->medico)->get(route('clinico.pacientes.tratamiento-actual.edit', $pendiente))
        ->assertRedirect(route('clinico.pacientes.tratamiento.edit', $pendiente));
    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $pendiente), ['tratamientos' => []])->assertForbidden();
});
