<?php

use App\Enums\MenuBarrera;
use App\Models\Barrera;
use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\User;
use Database\Seeders\BarrerasSeeder;
use Database\Seeders\DatabaseSeeder;

it('seeds the validated clinical information on a clean install without demo texts or users', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $hipertension = Enfermedad::query()->where('slug', 'hipertension')->firstOrFail();

    expect($hipertension->contenidos()->orderBy('orden')->get()->map(fn (Contenido $c): string => $c->titulo)->all())
        ->toBe(['¿Qué es?', '¿Qué es importante saber?', '¿A qué parte de mi cuerpo daña?', 'Consejos'])
        ->and(Contenido::query()->where('cuerpo->es', 'like', '[DEMO]%')->exists())->toBeFalse()
        ->and(Farmaco::query()->whereIn('nombre_comercial', ['Enalapril', 'Losartán', 'Amlodipino', 'Ezetimiba', 'Rosuvastatina', 'Atorvastatina'])->count())->toBe(6)
        ->and(Farmaco::query()->where('nombre_comercial', 'Ezetimiba')->firstOrFail()->enfermedades->pluck('slug')->all())->toBe(['hipercolesterolemia'])
        ->and(User::query()->count())->toBe(0);
});

it('loads the OMS barrier catalogue without overwriting later edits', function () {
    $this->seed(BarrerasSeeder::class);
    Barrera::query()->where('codigo', '1.6')->sole()->update(['nombre' => 'Editado']);
    $this->seed(BarrerasSeeder::class);

    expect(Barrera::query()->count())->toBe(30)
        ->and(Barrera::query()->where('menu', MenuBarrera::Principal)->count())->toBe(5)
        ->and(Barrera::query()->where('menu', MenuBarrera::Otro)->count())->toBe(3)
        ->and(Barrera::query()->where('codigo', '1.6')->sole()->nombre)->toBe('Editado');
});
