<?php

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;

test('a doctor can view and update their own patient', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();

    expect($medico->can('view', $paciente))->toBeTrue()
        ->and($medico->can('update', $paciente))->toBeTrue();
});

test('a doctor cannot access a patient from another centre', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->create();

    expect($paciente->centro_id)->not->toBe($medico->centro_id)
        ->and($medico->can('view', $paciente))->toBeFalse()
        ->and($medico->can('update', $paciente))->toBeFalse();
});

test('a doctor cannot access another doctor patient in the same centre', function () {
    $centro = Centro::factory()->create();
    $medico = User::factory()->medico()->for($centro)->create();
    $colega = User::factory()->medico()->for($centro)->create();
    $paciente = Paciente::factory()->for($colega, 'medico')->create();

    expect($paciente->centro_id)->toBe($medico->centro_id)
        ->and($medico->can('view', $paciente))->toBeFalse();
});

test('the superadmin can view any patient', function () {
    $superadmin = User::factory()->superadmin()->create();
    $paciente = Paciente::factory()->create();

    expect($superadmin->can('view', $paciente))->toBeTrue();
});

test('a blocked doctor cannot view even their own patients', function () {
    $medico = User::factory()->medico()->bloqueado()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();

    expect($medico->can('view', $paciente))->toBeFalse()
        ->and($medico->can('viewAny', Paciente::class))->toBeFalse();
});

test('a doctor who has been removed cannot view their patients', function () {
    $medico = User::factory()->medico()->create();
    $paciente = Paciente::factory()->for($medico, 'medico')->create();

    $medico->delete();

    expect($medico->can('view', $paciente))->toBeFalse();
});

test('only doctors with a centre can create patients', function () {
    $medico = User::factory()->medico()->create();
    $superadmin = User::factory()->superadmin()->create();

    expect($medico->can('create', Paciente::class))->toBeTrue()
        ->and($superadmin->can('create', Paciente::class))->toBeFalse();
});
