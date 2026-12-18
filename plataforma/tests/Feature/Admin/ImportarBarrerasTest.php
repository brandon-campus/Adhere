<?php

use App\Enums\DimensionOms;
use App\Enums\TipoNoAdherencia;
use App\Filament\Resources\Barreras\Pages\ListBarreras;
use App\Models\Barrera;
use App\Models\User;
use App\Services\ImportadorBarreras;
use Database\Seeders\BarrerasDetalleSeeder;
use Database\Seeders\BarrerasSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Excel con las cabeceras de Adhere y las filas indicadas.
 *
 * @param  list<list<string|float>>  $filas
 */
function excelDeBarreras(array $filas, array $cabecera = ['ID', 'Dimensión OMS', 'Sub-barrera / Problema Específico', 'Tipo de No Adherencia', 'Ejemplos de Frases en el Chat', 'Palabras Clave a Detectar', 'Texto de Intervención / Respuesta Automática']): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'barreras');
    $excel = new Writer;
    $excel->openToFile($ruta);
    foreach ([$cabecera, ...$filas] as $fila) {
        $excel->addRow(Row::fromValues($fila));
    }
    $excel->close();

    return $ruta;
}

it('adds the new barriers of the file', function () {
    $ruta = excelDeBarreras([[7.1, 'TRATAMIENTO', 'Barrera de prueba', 'No intencional', '"Una frase"', 'una, dos', 'Un consejo.']]);

    $resultado = app(ImportadorBarreras::class)->importar($ruta);

    expect($resultado)->toMatchArray(['creadas' => 1, 'errores' => []]);
    expect(Barrera::query()->where('codigo', '7.1')->sole())
        ->nombre->toBe('Barrera de prueba')
        ->dimension_oms->toBe(DimensionOms::Tratamiento)
        ->tipo_no_adherencia->toBe(TipoNoAdherencia::NoIntencional)
        ->frases_ejemplo->toBe('"Una frase"')
        ->palabras_clave->toBe('una, dos')
        ->recomendacion->toBe('Un consejo.')
        ->menu->toBeNull()
        ->activa->toBeTrue();
});

it('completes the empty fields of an existing barrier without replacing what was edited', function () {
    $barrera = Barrera::factory()->create(['codigo' => '1.6', 'nombre' => 'Olvido simple', 'recomendacion' => ['es' => 'Editado a mano']]);
    $ruta = excelDeBarreras([['1.6', 'SOCIOECONÓMICO', 'Olvido simple', 'No intencional', '', 'olvidé', 'Texto del Excel']]);

    expect(app(ImportadorBarreras::class)->importar($ruta))->toMatchArray(['creadas' => 0, 'completadas' => 1])
        ->and(app(ImportadorBarreras::class)->importar($ruta))->toMatchArray(['creadas' => 0, 'completadas' => 0, 'sin_cambios' => 1]);

    $actual = $barrera->fresh();
    expect($actual->recomendacion)->toBe('Editado a mano')
        ->and($actual->dimension_oms)->toBe($barrera->dimension_oms)
        ->and($actual->palabras_clave)->toBe('olvidé');
});

it('reports the wrong rows and imports the rest', function () {
    Barrera::factory()->create(['codigo' => '1.6', 'nombre' => 'Olvido simple']);
    $ruta = excelDeBarreras([
        ['7.1', 'OTRA COSA', 'Sin dimensión válida', 'Intencional'],
        ['7.2', 'PACIENTE', 'Tipo incorrecto', 'A veces'],
        ['', 'PACIENTE', 'Sin ID', 'Intencional'],
        ['1.6', 'PACIENTE', 'Otra barrera con un ID usado', 'Intencional'],
        ['7.3', 'PACIENTE', 'Olvido simple', 'Intencional'],
        ['7.4', 'PACIENTE', 'Correcta', 'Intencional'],
    ]);

    $resultado = app(ImportadorBarreras::class)->importar($ruta);

    expect($resultado['creadas'])->toBe(1)
        ->and($resultado['errores'])->toHaveCount(5)
        ->and($resultado['errores'][0])->toStartWith('Fila 2:');
});

it('rejects a file that is not an Excel or lacks the columns', function () {
    $texto = tempnam(sys_get_temp_dir(), 'barreras');
    file_put_contents($texto, 'no es un Excel');

    expect(app(ImportadorBarreras::class)->importar($texto)['errores'])->toHaveCount(1)
        ->and(app(ImportadorBarreras::class)->importar(excelDeBarreras([['a']], ['Otra']))['errores'])->toHaveCount(1)
        ->and(Barrera::query()->count())->toBe(0);
});

it('fills in the catalogue details from the client file', function () {
    $this->seed([BarrerasSeeder::class, BarrerasDetalleSeeder::class]);

    expect(Barrera::query()->whereNull('tipo_no_adherencia')->count())->toBe(0)
        ->and(Barrera::query()->whereNotNull('palabras_clave')->count())->toBe(27)
        ->and(Barrera::query()->where('codigo', '2.1')->sole()->tipo_no_adherencia)->toBe(TipoNoAdherencia::Intencional);
});

it('imports from the admin list and hides the inactive barriers by default', function () {
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->superadmin()->create());
    $activa = Barrera::factory()->create();
    $inactiva = Barrera::factory()->create(['activa' => false]);
    $archivo = UploadedFile::fake()->createWithContent('barreras.xlsx', file_get_contents(excelDeBarreras([['7.1', 'PACIENTE', 'Barrera importada', 'Intencional']])));

    Livewire::test(ListBarreras::class)
        ->assertCanSeeTableRecords([$activa])
        ->assertCanNotSeeTableRecords([$inactiva])
        ->callAction('importar', ['archivo' => $archivo])
        ->assertHasNoActionErrors()
        ->assertNotified();

    expect(Barrera::query()->where('codigo', '7.1')->exists())->toBeTrue()
        ->and(Storage::disk('local')->allFiles('importaciones'))->toBe([]);
});
