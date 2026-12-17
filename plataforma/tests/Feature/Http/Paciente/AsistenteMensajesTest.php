<?php

use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;

/**
 * Conversación con N mensajes numerados ("Mensaje 1" es el más antiguo).
 *
 * @return list<int> ids en orden
 */
function conversacionConMensajes(Paciente $paciente, int $total): array
{
    $conversacion = ConversacionAsistente::factory()->for($paciente)->create();

    return collect(range(1, $total))
        ->map(fn (int $n): int => MensajeAsistente::factory()->for($conversacion, 'conversacion')->create(['contenido' => "Mensaje {$n}"])->id)
        ->all();
}

it('opens the single conversation with the last 30 messages and offers the earlier ones', function () {
    $paciente = Paciente::factory()->create();
    conversacionConMensajes($paciente, 35);

    $respuesta = comoPaciente($paciente)->get(route('paciente.asistente'))->assertOk();

    $mensajes = collect($respuesta->viewData('mensajes'))->pluck('contenido');
    expect($mensajes)->toHaveCount(30)
        ->and($mensajes->first())->toBe('Mensaje 6')
        ->and($mensajes->last())->toBe('Mensaje 35')
        ->and($respuesta->viewData('hayMas'))->toBeTrue();
    $respuesta->assertSee(__('Ver mensajes anteriores'))
        ->assertDontSee(__('Nueva conversación'));
});

it('returns the previous page of messages, oldest first, until there are no more', function () {
    $paciente = Paciente::factory()->create();
    $ids = conversacionConMensajes($paciente, 65);
    $cliente = comoPaciente($paciente);

    // Primera vista: 36 a 65. Antes de "Mensaje 36" vienen 6 a 35 y todavía quedan 1 a 5.
    $cliente->getJson(route('paciente.asistente.mensajes.index', ['antes' => $ids[35]]))
        ->assertOk()
        ->assertJsonCount(30, 'mensajes')
        ->assertJsonPath('mensajes.0.contenido', 'Mensaje 6')
        ->assertJsonPath('mensajes.29.contenido', 'Mensaje 35')
        ->assertJsonPath('hay_mas', true);

    $cliente->getJson(route('paciente.asistente.mensajes.index', ['antes' => $ids[5]]))
        ->assertOk()
        ->assertJsonCount(5, 'mensajes')
        ->assertJsonPath('mensajes.0.contenido', 'Mensaje 1')
        ->assertJsonPath('hay_mas', false);
});

it('only pages through the patient own conversation', function () {
    $paciente = Paciente::factory()->create();
    conversacionConMensajes($paciente, 3);
    $ajenos = conversacionConMensajes(Paciente::factory()->create(), 3);

    $respuesta = comoPaciente($paciente)->getJson(route('paciente.asistente.mensajes.index', ['antes' => $ajenos[2] + 1]))
        ->assertOk()
        ->assertJsonCount(3, 'mensajes');

    expect(collect($respuesta->json('mensajes'))->pluck('id')->intersect($ajenos))->toBeEmpty();
});

it('shows the full welcome the first time and the short greeting only after a previous conversation', function () {
    $paciente = Paciente::factory()->create();
    $cliente = comoPaciente($paciente);

    $cliente->get(route('paciente.asistente'))
        ->assertOk()
        ->assertSee('Hola, soy el asistente con inteligencia artificial de Adhere.')
        ->assertDontSee('no diagnostico, cambio tratamientos');

    conversacionConMensajes($paciente, 2);
    auth('paciente')->forgetUser();
    $cliente->get(route('paciente.asistente'))
        ->assertOk()
        ->assertSee('no diagnostico, cambio tratamientos');
});
