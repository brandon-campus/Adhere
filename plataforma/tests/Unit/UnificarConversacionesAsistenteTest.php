<?php

use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use App\Models\Paciente;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Tests\TestCase;

/*
 * La migración cambia el esquema (índice único). En MySQL el DDL cierra la transacción de los tests de Feature,
 * así que este test usa truncado y, al terminar, deja la base marcada para que Feature la vuelva a crear limpia.
 */
uses(TestCase::class, DatabaseTruncation::class);

afterEach(function () {
    RefreshDatabaseState::$migrated = false;
});

function migracionUnificarConversaciones(): Migration
{
    return require database_path('migrations/2026_12_07_232505_unificar_conversaciones_asistente_por_paciente.php');
}

it('merges each patient conversations into the most recent one without deleting messages', function () {
    $migracion = migracionUnificarConversaciones();
    // Estado previo: varias conversaciones por paciente permitidas.
    $migracion->down();

    $paciente = Paciente::factory()->create();
    $vieja = ConversacionAsistente::factory()->for($paciente)->create(['updated_at' => now()->subDays(5)]);
    $reciente = ConversacionAsistente::factory()->for($paciente)->create(['updated_at' => now()->subDay()]);
    $intermedia = ConversacionAsistente::factory()->for($paciente)->create(['updated_at' => now()->subDays(3)]);
    $orden = collect([
        MensajeAsistente::factory()->for($vieja, 'conversacion')->create(['contenido' => 'Primera']),
        MensajeAsistente::factory()->for($intermedia, 'conversacion')->create(['contenido' => 'Segunda']),
        MensajeAsistente::factory()->for($reciente, 'conversacion')->create(['contenido' => 'Tercera']),
        MensajeAsistente::factory()->for($vieja, 'conversacion')->create(['contenido' => 'Cuarta']),
    ])->pluck('id');

    $otro = Paciente::factory()->create();
    $suya = ConversacionAsistente::factory()->for($otro)->create();
    $mensajeOtro = MensajeAsistente::factory()->for($suya, 'conversacion')->create();

    $migracion->up();

    expect($paciente->conversacion()->count())->toBe(1)
        ->and($paciente->conversacion->id)->toBe($reciente->id)
        ->and($reciente->mensajes()->orderBy('id')->pluck('id'))->toEqual($orden)
        ->and($reciente->mensajes()->orderBy('id')->pluck('contenido')->all())->toBe(['Primera', 'Segunda', 'Tercera', 'Cuarta'])
        ->and(MensajeAsistente::query()->count())->toBe(5)
        ->and($mensajeOtro->fresh()->conversacion_id)->toBe($suya->id)
        ->and(ConversacionAsistente::query()->whereKey([$vieja->id, $intermedia->id])->exists())->toBeFalse();
});

it('does not allow a second conversation for the same patient afterwards', function () {
    $paciente = Paciente::factory()->create();
    ConversacionAsistente::factory()->for($paciente)->create();

    expect(fn () => ConversacionAsistente::factory()->for($paciente)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});
