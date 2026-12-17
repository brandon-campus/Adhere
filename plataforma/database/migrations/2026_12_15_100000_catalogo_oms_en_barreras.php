<?php

use Database\Seeders\BarrerasSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo provisional (hasta el 15/12/2026). Se retira sin borrarlo: hay tomas que lo usan.
     *
     * @var list<string>
     */
    private const PROVISIONALES = ['olvido', 'no-necesito', 'efectos', 'tragar', 'sabor', 'me-encuentro-bien', 'sin-receta', 'dudas', 'se-acabo', 'fuera-casa'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('barreras', function (Blueprint $table) {
            $table->string('codigo', 20)->nullable()->after('slug')->comment('ID de la subbarrera en el catálogo OMS de Adhere (1.6)');
            $table->string('nombre', 120)->nullable()->after('codigo')->comment('Nombre clínico, para el profesional');
            $table->string('menu', 20)->nullable()->after('en_vista_simple')->comment('Dónde se ofrece en "No la tomé": principal, otro o null = solo clasificación');
        });

        Schema::table('barreras', function (Blueprint $table) {
            $table->dropColumn('en_vista_simple');
        });

        // Instalaciones con datos: el catálogo se actualiza al desplegar. En una base nueva lo carga el seeder.
        if (DB::table('barreras')->doesntExist()) {
            return;
        }

        DB::table('barreras')->whereIn('slug', self::PROVISIONALES)->update([
            'activa' => false,
            'recomendacion' => null,
            'sugerencia_medico' => null,
        ]);
        DB::table('barreras')->where('slug', 'fuera-casa')->update(['dimension_oms' => 'paciente']);

        (new BarrerasSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barreras', function (Blueprint $table) {
            $table->boolean('en_vista_simple')->default(false);
            $table->dropColumn(['codigo', 'nombre', 'menu']);
        });
    }
};
