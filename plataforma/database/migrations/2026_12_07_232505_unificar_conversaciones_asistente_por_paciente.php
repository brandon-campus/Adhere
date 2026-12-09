<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Una sola conversación por paciente con el asistente.
     *
     * Las conversaciones de cada paciente se unifican en la más reciente (la que ya conoce el agente de n8n por su id):
     * sus mensajes pasan a ella sin borrarse y conservan su orden (por id). Después se impide crear otra.
     */
    public function up(): void
    {
        $pacientes = DB::table('conversaciones_asistente')
            ->select('paciente_id')
            ->groupBy('paciente_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('paciente_id');

        foreach ($pacientes as $pacienteId) {
            DB::transaction(function () use ($pacienteId): void {
                $ids = DB::table('conversaciones_asistente')
                    ->where('paciente_id', $pacienteId)
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->pluck('id');

                $unica = $ids->shift();

                DB::table('mensajes_asistente')->whereIn('conversacion_id', $ids)->update(['conversacion_id' => $unica]);
                DB::table('conversaciones_asistente')->whereIn('id', $ids)->delete();
            });
        }

        Schema::table('conversaciones_asistente', function (Blueprint $table) {
            $table->unique('paciente_id');
        });
    }

    /**
     * Vuelve a permitir varias conversaciones. Los mensajes ya unificados no se separan.
     */
    public function down(): void
    {
        // MySQL usa el índice único para la clave foránea: se quita y se vuelve a crear con su índice normal.
        Schema::table('conversaciones_asistente', function (Blueprint $table) {
            $table->dropForeign(['paciente_id']);
            $table->dropUnique(['paciente_id']);
        });

        Schema::table('conversaciones_asistente', function (Blueprint $table) {
            $table->foreign('paciente_id')->references('id')->on('pacientes')->cascadeOnDelete();
        });
    }
};
