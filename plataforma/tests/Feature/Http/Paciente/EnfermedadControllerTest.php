<?php

use App\Enums\TipoContenido;
use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Paciente;

it('shows the active content of the patient diseases only', function () {
    $paciente = Paciente::factory()->create();
    $propia = Enfermedad::factory()->create();
    $paciente->enfermedades()->attach($propia);
    $visible = Contenido::factory()->for($propia)->create();
    $inactivo = Contenido::factory()->for($propia)->create(['activo' => false]);
    $deOtra = Contenido::factory()->create();

    comoPaciente($paciente)->get(route('paciente.enfermedad'))
        ->assertOk()
        ->assertSee($visible->titulo)
        ->assertDontSee($inactivo->titulo)
        ->assertDontSee($deOtra->titulo);
});

it('hides an audio card when no audio file was uploaded', function () {
    $paciente = Paciente::factory()->create();
    $enfermedad = Enfermedad::factory()->create();
    $paciente->enfermedades()->attach($enfermedad);
    $sinArchivo = Contenido::factory()->for($enfermedad)->create(['tipo' => TipoContenido::Audio, 'url' => null]);

    comoPaciente($paciente)->get(route('paciente.enfermedad'))->assertDontSee($sinArchivo->titulo);
});

it('embeds YouTube videos without tracking cookies', function () {
    $paciente = Paciente::factory()->create();
    $enfermedad = Enfermedad::factory()->create();
    $paciente->enfermedades()->attach($enfermedad);
    Contenido::factory()->for($enfermedad)->create(['tipo' => TipoContenido::Video, 'url' => ['es' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']]);

    comoPaciente($paciente)->get(route('paciente.enfermedad'))->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
});

it('groups the content in one block per disease, collapsed by default', function () {
    $paciente = Paciente::factory()->create();
    [$primera, $segunda] = Enfermedad::factory()->count(2)->sequence(['orden' => 1], ['orden' => 2])->create();
    $paciente->enfermedades()->attach([$primera->id, $segunda->id]);
    $deLaPrimera = Contenido::factory()->for($primera)->create();
    $deLaSegunda = Contenido::factory()->for($segunda)->create();

    comoPaciente($paciente)->get(route('paciente.enfermedad'))
        ->assertOk()
        ->assertSeeInOrder([$primera->nombre, $deLaPrimera->titulo, $segunda->nombre, $deLaSegunda->titulo])
        ->assertDontSee('<details open', false);
});
