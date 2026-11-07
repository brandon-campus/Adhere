<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos [DEMO] para desarrollo y pruebas. Nunca datos reales de pacientes.
     */
    public function run(): void
    {
        $this->call([
            CatalogoDemoSeeder::class,
            PacientesDemoSeeder::class,
        ]);
    }
}
