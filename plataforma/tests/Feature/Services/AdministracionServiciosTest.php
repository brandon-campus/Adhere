<?php

use App\Enums\EstadoToma;
use App\Models\Barrera;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;
use App\Services\ExportacionEstudio;
use App\Services\ImportadorFarmacos;
use App\Services\MetricasAdministracion;

function csvTemporal(string $contenido): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($ruta, $contenido);

    return $ruta;
}

it('imports drugs from a semicolon CSV, updating existing ones and reporting bad rows', function () {
    Enfermedad::factory()->create(['slug' => 'hipertension']);
    $existente = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Losartán', 'principio_activo' => 'Losartán', 'concentracion' => '50 mg', 'fuente' => 'Original']);

    $csv = "\u{FEFF}nombre_comercial;principio_activo;concentracion;unidades;enfermedades;para_que_sirve_es;para_que_sirve_ca;revisado_at\n"
        ."[DEMO] Enalapril;Enalapril;10 mg;comprimido|sobre;hipertension;Baja la tensión;Baixa la tensió;2026-11-01\n"
        ."[DEMO] Losartán;Losartán;50 mg;comprimido;;Texto nuevo;;\n"
        ."[DEMO] Malo;Malo;;jarabe;;;;\n"
        ."[DEMO] Otro;Otro;;comprimido;inexistente;;;\n"
        .";;;;;;;\n";

    $resultado = app(ImportadorFarmacos::class)->importar(csvTemporal($csv));

    expect($resultado['creados'])->toBe(1)
        ->and($resultado['actualizados'])->toBe(1)
        ->and($resultado['errores'])->toHaveCount(2)
        ->and($resultado['errores'][0])->toContain('Fila 4')->toContain('jarabe');

    $enalapril = Farmaco::query()->where('principio_activo', 'Enalapril')->sole();
    expect($enalapril->unidades)->toBe(['comprimido', 'sobre'])
        ->and($enalapril->getTranslations('para_que_sirve'))->toEqual(['es' => 'Baja la tensión', 'ca' => 'Baixa la tensió'])
        ->and($enalapril->enfermedades->pluck('slug')->all())->toBe(['hipertension'])
        ->and($enalapril->revisado_at->toDateString())->toBe('2026-11-01');

    $existente->refresh();
    expect($existente->getTranslation('para_que_sirve', 'es'))->toBe('Texto nuevo')
        ->and($existente->fuente)->toBe('Original');
});

it('rejects a CSV without the required columns', function () {
    $resultado = app(ImportadorFarmacos::class)->importar(csvTemporal("nombre,otra\nA,B\n"));

    expect($resultado['creados'])->toBe(0)
        ->and($resultado['errores'][0])->toContain('nombre_comercial');
});

it('builds an importable template', function () {
    Enfermedad::factory()->create(['slug' => 'hipertension']);

    $resultado = app(ImportadorFarmacos::class)->importar(csvTemporal(ImportadorFarmacos::plantilla()));

    expect($resultado)->toMatchArray(['creados' => 1, 'errores' => []]);
});

it('computes global and weekly adherence over resolved doses', function () {
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Tomada, 'programada_para' => now()->subDays(1)]);
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Tomada, 'programada_para' => now()->subDays(2)]);
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::NoTomada, 'programada_para' => now()->subDays(3)]);
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::SinRegistro, 'programada_para' => now()->subDays(4)]);
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Pendiente, 'programada_para' => now()->addHour()]);

    $metricas = app(MetricasAdministracion::class);

    expect($metricas->adherenciaGlobal(now()->subDays(10), now()))->toBe(['tomadas' => 2, 'total' => 4, 'porcentaje' => 50])
        ->and($metricas->adherenciaPorCentro(now()->subDays(10), now()))->toBe([$tratamiento->paciente->centro_id => 50])
        ->and($metricas->adherenciaSemanal(12))->toHaveCount(12);
});

it('counts reported barriers by WHO dimension', function () {
    TomaBarrera::factory()->for(Barrera::factory()->state(['dimension_oms' => 'sistema']))->create();
    TomaBarrera::factory()->create(['barrera_id' => null, 'texto_libre' => 'otro']);

    $conteo = app(MetricasAdministracion::class)->barrerasPorDimension(now()->subDay(), now()->addMinute());

    expect($conteo['sistema'])->toBe(1)
        ->and($conteo['otro'])->toBe(1)
        ->and($conteo['paciente'])->toBe(0);
});

it('exports a pseudonymised summary per patient and drug', function () {
    $tratamiento = Tratamiento::factory()->create();
    $tratamiento->paciente->forceFill(['telefono' => '600000000'])->save();
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Tomada, 'programada_para' => now()->subDays(1)]);
    $noTomada = Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::NoTomada, 'programada_para' => now()->subDays(2)]);
    TomaBarrera::factory()->for($noTomada)->for(Barrera::factory()->state(['slug' => 'olvido']))->create(['texto_libre' => 'Mi vecino Juan']);

    $exportacion = app(ExportacionEstudio::class);
    $resumen = iterator_to_array($exportacion->resumen(now()->subDays(7), now()), false);
    $detalle = iterator_to_array($exportacion->detalleTomas(now()->subDays(7), now()), false);

    $fila = array_combine($resumen[0], $resumen[1]);
    expect($resumen)->toHaveCount(2)
        ->and($fila['codigo_paciente'])->toBe($tratamiento->paciente->codigo)
        ->and($fila['tomas_resueltas'])->toBe(2)
        ->and($fila['adherencia_pct'])->toBe(50)
        ->and($fila['barreras'])->toBe('olvido:1')
        ->and($detalle)->toHaveCount(3);

    $todo = json_encode([$resumen, $detalle]);
    expect($todo)->not->toContain('600000000')->not->toContain('Juan');
});
