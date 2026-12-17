<?php

use App\Enums\DimensionOms;
use App\Enums\OrigenIntervencion;
use App\Models\Barrera;
use App\Models\BarreraDetectada;
use App\Models\Centro;
use App\Models\Intervencion;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\ResumenClinico;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('redirects guests to the login form', function () {
    get(route('clinico.pacientes.index'))->assertRedirect(route('clinico.login'));
});

it('lists only the doctor own patients', function () {
    $centro = Centro::factory()->create();
    $medico = User::factory()->medico()->for($centro)->create();
    $propio = Paciente::factory()->for($medico, 'medico')->create(['codigo' => 'PAC-TGN-001']);
    $deColega = Paciente::factory()->for(User::factory()->medico()->for($centro), 'medico')->create(['codigo' => 'PAC-TGN-002']);
    $deOtroCentro = Paciente::factory()->create(['codigo' => 'PAC-BCN-001']);

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertSee($propio->codigo)
        ->assertDontSee($deColega->codigo)
        ->assertDontSee($deOtroCentro->codigo);
});

it('hides patients who were deactivated', function () {
    $medico = User::factory()->medico()->create();
    $inactivo = Paciente::factory()->inactivo()->for($medico, 'medico')->create();

    actingAs($medico)->get(route('clinico.pacientes.index'))->assertDontSee($inactivo->codigo);
});

it('shows one traffic-light square per medication with its adherence', function () {
    $this->freezeTime();
    $medico = User::factory()->medico()->create();
    $tratamiento = Tratamiento::factory()->for(Paciente::factory()->for($medico, 'medico'))->create();
    Pauta::factory()->for($tratamiento)->create();
    Toma::factory()->count(3)->tomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 1)])->create();
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => now()->subDays(5)]);

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertSee($tratamiento->nombreConDosis().': 75 % ('.__('enums.nivel.mejorable').')');
});

it('runs a constant number of queries regardless of the number of patients', function () {
    $medico = User::factory()->medico()->create();
    $contar = function () use ($medico): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        actingAs($medico)->get(route('clinico.pacientes.index'))->assertOk();

        return count(DB::getQueryLog());
    };
    Tratamiento::factory()->for(Paciente::factory()->for($medico, 'medico'))->has(Pauta::factory())->create();
    $contar();
    $conUno = $contar();

    Tratamiento::factory()->count(4)->for(Paciente::factory()->for($medico, 'medico'))->has(Pauta::factory())->create();

    expect($contar())->toBe($conUno);
});

it('opens the patient record from each row', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create(['codigo' => 'PAC-TGN-001']);

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertSee(route('clinico.pacientes.show', $paciente), false)
        ->assertDontSee('Nombre oculto');
});

it('shows the patient record and logs the access for auditing', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create(['codigo' => 'PAC-TGN-001']);

    actingAs($medico)->get(route('clinico.pacientes.show', $paciente))
        ->assertOk()
        ->assertSee('PAC-TGN-001')
        ->assertSee(__('Detalle de medicación'));

    $this->assertDatabaseHas('auditoria_accesos', ['user_id' => $medico->id, 'paciente_id' => $paciente->id, 'accion' => 'ver_ficha']);
});

it('forbids opening the record of another doctor patient', function () {
    $paciente = Paciente::factory()->create();

    actingAs(User::factory()->medico()->create())->get(route('clinico.pacientes.show', $paciente))->assertForbidden();

    $this->assertDatabaseCount('auditoria_accesos', 0);
});

it('shows one medication table with schedule, start, phase and the assistant barriers with their count', function () {
    $this->travelTo('2026-11-13 10:00:00');
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();
    $reciente = Tratamiento::factory()->for($paciente)->create();
    Pauta::factory()->for($reciente)->create(['horas' => ['08:00', '21:00'], 'inicio' => '2026-10-20']);
    $antiguo = Tratamiento::factory()->for($paciente)->create();
    Pauta::factory()->for($antiguo)->create(['horas' => ['14:00'], 'inicio' => '2025-05-15']);
    $olvido = Barrera::factory()->create(['nombre' => 'Olvido simple', 'dimension_oms' => DimensionOms::Paciente, 'texto' => ['es' => 'Me olvidé'], 'sugerencia_medico' => ['es' => 'Asociar la toma al desayuno.']]);
    foreach (range(1, 2) as $dia) {
        TomaBarrera::factory()->for($olvido)->for(Toma::factory()->noTomada()->for($reciente)->state(['programada_para' => now()->subDays($dia)]))->create();
    }
    // Detecciones del asistente: se suman a los motivos marcados y cuentan todas, también las que antes se descartaban.
    BarreraDetectada::factory()->for($paciente)->for($reciente)->for($olvido, 'barrera')->descartada()->create(['subbarrera' => 'Se le olvida']);
    BarreraDetectada::factory()->for($paciente)->for($reciente)->create(['subbarrera' => 'Desánimo', 'dimension' => 'Factores socioeconómicos']);
    BarreraDetectada::factory()->for($paciente)->create(['tratamiento_id' => null, 'subbarrera' => 'Miedo a efectos', 'dimension' => 'Desconocida']);
    Intervencion::factory()->for($paciente)->create(['origen' => OrigenIntervencion::Asistente, 'user_id' => null, 'texto' => '[DEMO] Recordatorio del asistente', 'fecha' => '2026-11-12']);
    Intervencion::factory()->for($paciente)->for($medico, 'autor')->create(['texto' => '[DEMO] Llamada del médico', 'fecha' => '2026-11-11']);

    $respuesta = actingAs($medico)->get(route('clinico.pacientes.show', $paciente));

    // Un solo bloque de intervenciones (solo las de Adhere) y uno de sugerencias (asistente y catálogo).
    expect(substr_count($respuesta->getContent(), __('Intervenciones realizadas')))->toBe(1)
        ->and(substr_count($respuesta->getContent(), __('Sugerencias para el facultativo')))->toBe(1);

    $respuesta
        ->assertOk()
        ->assertSee(now()->translatedFormat('F'))
        ->assertSeeInOrder([__('Detalle de medicación'), $reciente->farmaco->nombre_comercial, '1-0-1', '20/10/2026', __('Iniciación'), 'Olvido simple', '(x3)', 'Desánimo', '(x1)'])
        ->assertSeeInOrder([$antiguo->farmaco->nombre_comercial, '0-1-0', '15/5/2025', __('Implementación'), __('Ninguna')])
        ->assertSeeInOrder([__('Sin medicamento identificado'), 'Miedo a efectos', '(x1)'])
        // Las mismas 5 barreras, por dimensión.
        ->assertViewHas('dimensiones', fn ($filas): bool => $filas->mapWithKeys(fn (array $f): array => [$f['dimension']?->value ?? 'sin' => $f['total']])->all()
            === ['paciente' => 3, 'tratamiento' => 0, 'enfermedad' => 0, 'sistema' => 0, 'socioeconomica' => 1, 'sin' => 1])
        ->assertSee(__('Sin clasificar'))
        ->assertSeeInOrder([__('Intervenciones realizadas'), '[DEMO] Recordatorio del asistente'])
        ->assertDontSee('[DEMO] Llamada del médico')
        // Sin tomas extra, no se menciona el sobreuso.
        ->assertDontSee(__('Sobreuso/dosis extra:'))
        ->assertSeeInOrder([__('Sugerencias para el facultativo'), 'Asociar la toma al desayuno.'])
        // Una sola tabla y sin revisión de barreras.
        ->assertDontSee(__('Informe del asistente'))
        ->assertDontSee(__('Descartar'))
        ->assertDontSee('barreras-detectadas');
});

it('shows the supplements the patient takes', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();
    $paciente->suplementos()->create(['nombre' => '[DEMO] Omega']);

    actingAs($medico)->get(route('clinico.pacientes.show', $paciente))
        ->assertSeeInOrder([__('Suplementos que toma:'), '[DEMO] Omega']);
});

it('shows the extra doses below the table only when there are any', function () {
    $this->travelTo('2026-11-13 10:00:00');
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();
    $tratamiento = Tratamiento::factory()->for($paciente)->create();
    Pauta::factory()->for($tratamiento)->create();
    Toma::factory()->count(2)->tomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 1)])->create(['extra' => true]);

    actingAs($medico)->get(route('clinico.pacientes.show', $paciente))
        ->assertSeeInOrder([__('Sobreuso/dosis extra:'), $tratamiento->nombreConDosis().' (2 dosis)']);
});

it('shows how many times an as-needed medication was used instead of its schedule', function () {
    $this->travelTo('2026-11-13 10:00:00');
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();
    $inhalador = Tratamiento::factory()->for($paciente)->create();
    Pauta::factory()->for($inhalador)->create(['horas' => [], 'a_demanda' => true, 'inicio' => '2026-10-20']);
    foreach (range(1, 3) as $hora) {
        Toma::factory()->tomada()->for($inhalador)->create(['programada_para' => now()->subDay()->setTime($hora + 8, 0), 'a_demanda' => true]);
    }

    actingAs($medico)->get(route('clinico.pacientes.show', $paciente))
        ->assertOk()
        ->assertSeeInOrder([$inhalador->farmaco->nombre_comercial, __('A demanda'), trans_choice('Usado :count vez|Usado :count veces', 3)]);
});

it('records an encrypted clinical note', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();

    actingAs($medico)->post(route('clinico.pacientes.notas.store', $paciente), ['texto' => 'Refiere mareos'])
        ->assertRedirect(route('clinico.pacientes.show', $paciente));

    expect(DB::table('notas_clinicas')->value('texto'))->not->toBe('Refiere mareos')
        ->and($paciente->notasClinicas()->sole()->texto)->toBe('Refiere mareos');
});

it('forbids writing notes on another doctor patient', function (string $ruta, array $datos) {
    $paciente = Paciente::factory()->create();

    actingAs(User::factory()->medico()->create())->post(route($ruta, $paciente), $datos)->assertForbidden();
})->with([
    'note' => ['clinico.pacientes.notas.store', ['texto' => 'x']],
]);

it('shows the patient check as information only, without any action', function () {
    $medico = User::factory()->medico()->create();
    Paciente::factory()->for($medico, 'medico')->create();

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertSeeInOrder([__('Check paciente'), __('Sin respuesta del paciente')])
        ->assertDontSee('Registrar revisión');
});

it('counts in the list the same barriers the record adds up', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();
    $otro = Paciente::factory()->for($medico, 'medico')->create();
    $tratamiento = Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();
    $barrera = Barrera::factory()->create();

    // Cuenta: un motivo marcado y dos detecciones. No cuentan las de hace más de 90 días ni las de un tratamiento retirado.
    foreach ([[$tratamiento, 2], [$tratamiento, 120], [Tratamiento::factory()->for($paciente)->create(['activo' => false]), 2]] as [$t, $dias]) {
        TomaBarrera::factory()->for($barrera)->for(Toma::factory()->noTomada()->for($t)->state(['programada_para' => now()->subDays($dias)]))->create();
    }
    BarreraDetectada::factory()->count(2)->for($paciente)->create();

    $filas = app(ResumenClinico::class)->listado($medico)->keyBy(fn (array $fila): int => $fila['paciente']->id);

    expect($filas[$paciente->id]['barreras'])->toBe(3)
        ->and($filas[$paciente->id]['barreras'])->toBe(app(ResumenClinico::class)->ficha($paciente)['dimensiones']->sum('total'))
        ->and($filas[$otro->id]['barreras'])->toBe(0);
});
