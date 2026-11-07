<?php

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

it('lists only the doctor own patients from their centre', function () {
    $centro = Centro::factory()->create();
    $medico = User::factory()->medico()->for($centro)->create();
    $propios = Paciente::factory()->count(2)->for($medico, 'medico')->create();
    Paciente::factory()->for(User::factory()->medico()->for($centro), 'medico')->create();
    Paciente::factory()->create();

    $visibles = Paciente::query()->visiblesPara($medico)->pluck('id');

    expect($visibles->sort()->values()->all())->toBe($propios->pluck('id')->sort()->values()->all());
});

it('lists every patient for the superadmin', function () {
    Paciente::factory()->count(3)->create();

    expect(Paciente::query()->visiblesPara(User::factory()->superadmin()->create())->count())->toBe(3);
});

it('does not store the patient name on the server', function () {
    $columnas = Schema::getColumnListing('pacientes');

    expect($columnas)->not->toContain('nombre')
        ->not->toContain('name')
        ->not->toContain('apellidos');
});

it('stores the phone number encrypted', function () {
    $paciente = Paciente::factory()->create(['telefono' => '+34600000000']);

    $enBaseDeDatos = DB::table('pacientes')->where('id', $paciente->id)->value('telefono');

    expect($enBaseDeDatos)->not->toBe('+34600000000')
        ->and($paciente->fresh()->telefono)->toBe('+34600000000');
});
