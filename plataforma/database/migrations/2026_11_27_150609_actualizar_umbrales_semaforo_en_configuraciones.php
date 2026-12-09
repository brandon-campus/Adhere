<?php

use App\Services\Ajustes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nuevos umbrales del semáforo pedidos por la clienta (27/11): Óptima ≥ 80 %, Moderada 70–79 %, Baja < 70 %.
     * Solo actualiza los valores que el superadministrador tenga guardados; si no hay ninguno,
     * ya se usan los nuevos valores por defecto de config/adhere.php.
     */
    public function up(): void
    {
        foreach (['umbral_buena' => 80, 'umbral_mejorable' => 70] as $clave => $valor) {
            DB::table('configuraciones')
                ->where('clave', $clave)
                ->update(['valor' => json_encode($valor), 'updated_at' => now()]);
        }

        Cache::forget(Ajustes::CACHE_KEY);
    }

    /**
     * Sin vuelta atrás: no se conocen los valores que hubiera guardados antes.
     */
    public function down(): void
    {
        //
    }
};
