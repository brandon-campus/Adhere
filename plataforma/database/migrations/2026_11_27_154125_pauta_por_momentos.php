<?php

use App\Services\ConversionPautasAMomentos;
use App\Support\Momentos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pauta por momentos del día (Mañana · Tarde · Noche), pedido de la clienta (27/11).
     * Añade las columnas y convierte los datos existentes sin borrar tomas.
     */
    public function up(): void
    {
        Schema::table('pautas', function (Blueprint $table) {
            $table->json('momentos')->nullable()->after('horas')->comment('{manana: {cantidad, hora}, ...}; null = pauta por horas');
        });

        Schema::table('tomas', function (Blueprint $table) {
            $table->decimal('cantidad', 5, 2)->nullable()->after('programada_para')->comment('Unidades de esta toma; null = la del tratamiento');
        });

        app(ConversionPautasAMomentos::class)->convertirTodo();
    }

    /**
     * Vuelve a pautas por horas: las propuestas recuperan horas (las propuestas por defecto de cada momento).
     */
    public function down(): void
    {
        DB::table('tratamientos')->whereNotNull('pauta_propuesta')->orderBy('id')->each(function (object $fila): void {
            $propuesta = json_decode($fila->pauta_propuesta, true) ?? [];

            if (! isset($propuesta['momentos'])) {
                return;
            }

            $momentos = Momentos::normalizar($propuesta['momentos']);
            unset($propuesta['momentos']);
            $propuesta['horas'] = collect($momentos)->filter(fn (float $c): bool => $c > 0)->keys()->map(fn (string $m): string => Momentos::HORAS_POR_DEFECTO[$m])->values()->all();

            DB::table('tratamientos')->where('id', $fila->id)->update(['pauta_propuesta' => json_encode($propuesta)]);
        });

        Schema::table('tomas', function (Blueprint $table) {
            $table->dropColumn('cantidad');
        });

        Schema::table('pautas', function (Blueprint $table) {
            $table->dropColumn('momentos');
        });
    }
};
