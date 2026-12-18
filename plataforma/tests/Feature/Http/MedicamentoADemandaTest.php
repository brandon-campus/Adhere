<?php

use App\Console\Commands\EnviarRecordatoriosToma;
use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Models\Centro;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\AdherenciaService;
use App\Services\MaterializadorDeTomas;
use App\Services\PlanTratamientos;
use App\Services\TratamientoIndicado;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;

beforeEach(function () {
    $this->travelTo('2026-11-10 12:00:00');
    $this->centro = Centro::factory()->create(['codigo' => 'TGN']);
    $this->medico = User::factory()->medico()->for($this->centro)->create();
    $this->farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Inhalador']);
});

/**
 * Paciente activo con un medicamento a demanda en curso.
 */
function pacienteConADemanda(Centro $centro, User $medico, Farmaco $farmaco): Tratamiento
{
    $paciente = Paciente::factory()->for($centro)->for($medico, 'medico')->create();

    return app(PlanTratamientos::class)->crear($paciente, [
        'farmaco_id' => $farmaco->id, 'unidad' => 'sobre', 'a_demanda' => true,
        'momentos' => ['manana' => 0, 'tarde' => 0, 'noche' => 0],
        'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]);
}

it('lets the doctor indicate a medication on demand when loading the treatment', function () {
    $paciente = Paciente::factory()->pendiente()->for($this->centro)->for($this->medico, 'medico')->create();

    actingAs($this->medico)->get(route('clinico.pacientes.tratamiento.edit', $paciente))
        ->assertOk()
        ->assertSee(__('A demanda'));

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento.update', $paciente), ['tratamientos' => [[
        'farmaco_id' => $this->farmaco->id, 'concentracion' => '100 mg', 'unidad' => 'sobre', 'a_demanda' => '1',
        // Con "A demanda" las casillas Mañana / Tarde / Noche se ocultan y se ignoran.
        'momentos' => ['manana' => 0, 'tarde' => 0, 'noche' => 0],
        'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]])->assertSessionHasNoErrors()->assertRedirect(route('clinico.pacientes.anadido', $paciente));

    expect($paciente->tratamientos()->sole()->pauta_propuesta)->toMatchArray(['a_demanda' => true, 'momentos' => null]);
});

it('lets the doctor switch a medication in progress to on demand when editing the treatment', function () {
    $paciente = Paciente::factory()->for($this->centro)->for($this->medico, 'medico')->create();
    $tratamiento = Tratamiento::factory()->for($paciente)->for($this->farmaco)->create(['cantidad' => 1, 'unidad' => 'sobre']);
    $pauta = Pauta::factory()->for($tratamiento)->create([
        'horas' => ['09:00'], 'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '09:00']], 'inicio' => '2026-11-01',
    ]);
    app(MaterializadorDeTomas::class)->materializar($pauta, now(), now()->addDays(7)->endOfDay());

    actingAs($this->medico)->put(route('clinico.pacientes.tratamiento-actual.update', $paciente), ['tratamientos' => [[
        'tratamiento_id' => $tratamiento->id, 'unidad' => 'sobre', 'a_demanda' => '1',
        'momentos' => ['manana' => 0, 'tarde' => 0, 'noche' => 0],
        'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]])->assertSessionHasNoErrors()->assertRedirect(route('clinico.pacientes.show', $paciente));

    $vigente = $tratamiento->fresh()->pautaVigente;

    expect($vigente->a_demanda)->toBeTrue()
        ->and($vigente->horas_por_confirmar)->toBeFalse()
        ->and($vigente->corta())->toBe(__('A demanda'))
        ->and($tratamiento->tomas()->where('estado', EstadoToma::Pendiente)->where('programada_para', '>', now())->count())->toBe(0);
});

it('does not generate scheduled doses or reminders for a medication on demand', function () {
    Notification::fake();
    $tratamiento = pacienteConADemanda($this->centro, $this->medico, $this->farmaco);

    expect(app(MaterializadorDeTomas::class)->materializarHorizonte())->toBe(0)
        ->and($tratamiento->tomas()->count())->toBe(0);

    artisan(EnviarRecordatoriosToma::class)->assertSuccessful();
    Notification::assertNothingSent();
});

it('shows the medication on demand to the patient and lets them register a dose at any time from "Registrar toma"', function () {
    $tratamiento = pacienteConADemanda($this->centro, $this->medico, $this->farmaco);
    $paciente = $tratamiento->paciente;

    // Un mismo dispositivo para todas las peticiones del paciente.
    $cliente = comoPaciente($paciente);

    $cliente->get(route('paciente.inicio'))
        ->assertOk()
        ->assertViewHas('a_demanda', fn ($tratamientos) => $tratamientos->pluck('id')->all() === [$tratamiento->id])
        ->assertSee(route('paciente.tomas.a-demanda', $tratamiento), false)
        ->assertSee(__('A demanda'));

    $cliente->get(route('paciente.tratamiento', ['t' => $tratamiento->id]))
        ->assertOk()
        ->assertSee(__('A demanda'))
        // Sin botón para abrir "Modificar horario de las tomas": a demanda no hay horario.
        ->assertDontSee('@click="hoja = \'alarmas\'"', false);

    $this->travelTo('2026-11-10 23:40:00');
    $cliente->post(route('paciente.tomas.a-demanda', $tratamiento))
        ->assertRedirect(route('paciente.inicio'));

    $toma = $tratamiento->tomas()->sole();

    expect($toma->a_demanda)->toBeTrue()
        ->and($toma->estado)->toBe(EstadoToma::Tomada)
        ->and($toma->registrada_en->format('H:i'))->toBe('23:40');

    // Otro paciente no puede registrar tomas de este medicamento.
    $otro = Paciente::factory()->for($this->centro)->create();
    $this->flushSession();
    app('auth')->forgetGuards();
    comoPaciente($otro)->post(route('paciente.tomas.a-demanda', $tratamiento))->assertNotFound();
});

it('does not count as a change when the patient accepts a medication indicated on demand at registration', function () {
    $paciente = Paciente::factory()->pendiente()->for($this->centro)->for($this->medico, 'medico')->create();
    app(TratamientoIndicado::class)->guardar($paciente, [], [[
        'farmaco_id' => $this->farmaco->id, 'unidad' => 'sobre', 'a_demanda' => true,
        'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]);

    $propuesta = app(TratamientoIndicado::class)->propuesta($paciente);
    $enviado = ['farmaco_id' => $this->farmaco->id, 'unidad' => 'sobre', 'a_demanda' => '1', 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'];

    // Aceptar lo indicado no es un cambio para el profesional.
    expect(app(TratamientoIndicado::class)->cambios($propuesta, [$enviado]))->toBe([]);
});

it('does not count doses on demand for the adherence percentage or the traffic light', function () {
    $tratamiento = pacienteConADemanda($this->centro, $this->medico, $this->farmaco);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subHour(), 'a_demanda' => true]);

    $programado = Tratamiento::factory()->for($tratamiento->paciente)->create();
    Toma::factory()->tomada()->for($programado)->create(['programada_para' => now()->subDay()]);
    Toma::factory()->noTomada()->for($programado)->create(['programada_para' => now()->subDays(2)]);

    $adherencia = app(AdherenciaService::class);
    [$desde, $hasta] = $adherencia->periodoActual();
    $resumen = $adherencia->porTratamiento([$tratamiento->id, $programado->id], $desde, $hasta);

    expect($resumen[$tratamiento->id]['total'])->toBe(0)
        ->and($resumen[$tratamiento->id]['nivel'])->toBe(NivelAdherencia::SinDatos)
        ->and($resumen[$programado->id]['porcentaje'])->toBe(50);

    // Inicio del paciente: el mes cuenta solo las tomas programadas.
    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))
        ->assertViewHas('adherencia_mes', ['tomadas' => 1, 'total' => 2, 'porcentaje' => 50]);
});
