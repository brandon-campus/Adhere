<?php

use App\Enums\DimensionOms;
use App\Exceptions\AsistenteNoDisponibleException;
use App\Models\Barrera;
use App\Models\ConversacionAsistente;
use App\Models\Paciente;
use App\Services\Asistente\ProveedorWebhook;
use App\Services\Asistente\RespuestaAsistente;
use App\Services\RegistroDeteccionesAsistente;
use Illuminate\Support\Facades\Http;

it('treats an n8n error flag as a failure instead of a normal answer', function () {
    Http::fake(['*' => Http::response(['respuesta' => 'Ahora mismo no puedo responder.', 'alarma' => false, 'error' => true])]);
    $paciente = Paciente::factory()->create();
    $conversacion = ConversacionAsistente::query()->create(['paciente_id' => $paciente->id]);

    (new ProveedorWebhook('https://n8n.test/webhook', 5))->responder($paciente, $conversacion, 'Hola', collect());
})->throws(AsistenteNoDisponibleException::class);

it('links what the assistant detects to the active catalogue', function (string $subbarrera) {
    Barrera::factory()->create(['slug' => 'olvido', 'activa' => false]);
    $olvido = Barrera::factory()->create(['codigo' => '1.6', 'nombre' => 'Olvido simple / Despiste puntual']);
    $paciente = Paciente::factory()->create();
    $mensaje = ConversacionAsistente::query()->create(['paciente_id' => $paciente->id])
        ->mensajes()->create(['rol' => 'asistente', 'contenido' => '[DEMO] Respuesta']);

    app(RegistroDeteccionesAsistente::class)->registrar($paciente, $mensaje, new RespuestaAsistente(
        texto: '[DEMO] Respuesta',
        barreras: [['dimension' => 'Paciente', 'subbarrera' => $subbarrera, 'medicamento' => null]],
    ));

    expect($paciente->barrerasDetectadas()->sole()->barrera_id)->toBe($olvido->id);
})->with(['1.6 Olvido', 'Olvido simple / Despiste puntual', 'despiste puntual']);

it('converts the assistant free text into an OMS dimension', function (string $texto, ?DimensionOms $dimension) {
    expect(DimensionOms::desdeTexto($texto))->toBe($dimension);
})->with([
    ['PACIENTE', DimensionOms::Paciente],
    ['Factores relacionados con el tratamiento', DimensionOms::Tratamiento],
    ['Enfermedad', DimensionOms::Enfermedad],
    ['Sistema sanitario', DimensionOms::Sistema],
    ['Socioeconómico', DimensionOms::Socioeconomica],
    ['Otra', null],
]);
