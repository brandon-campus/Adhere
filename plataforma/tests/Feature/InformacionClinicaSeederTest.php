<?php

use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\User;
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
