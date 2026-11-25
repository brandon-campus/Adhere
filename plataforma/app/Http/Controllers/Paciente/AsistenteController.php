<?php

namespace App\Http\Controllers\Paciente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\MensajeAsistenteRequest;
use App\Models\Tratamiento;
use App\Services\AsistentePaciente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pestaña Asistente (PRD §5.4): chat con el asistente automático.
 * La pantalla se pinta en Blade; los mensajes se envían a un endpoint JSON desde Alpine.
 * El paciente puede empezar una conversación nueva y volver a abrir las anteriores (?c=id).
 */
class AsistenteController extends Controller
{
    public function index(Request $request, AsistentePaciente $asistente): View
    {
        $paciente = $request->user('paciente');
        $conversacion = $asistente->conversacionActual($paciente, $request->integer('c') ?: null);
        $mensajes = $asistente->historial($conversacion);

        return view('paciente.asistente', [
            'conversacionId' => $conversacion?->id,
            'mensajes' => $mensajes->map(AsistentePaciente::presentar(...))->all(),
            'conversaciones' => $asistente->conversaciones($paciente),
            'medicamentos' => $paciente->tratamientos()
                ->where('activo', true)
                ->whereHas('farmaco')
                ->with('farmaco')
                ->orderBy('id')
                ->get()
                ->map(fn (Tratamiento $t): string => $t->farmaco->nombre_comercial)
                ->unique()
                ->values(),
            'simulado' => $asistente->esSimulado(),
        ]);
    }

    public function store(MensajeAsistenteRequest $request, AsistentePaciente $asistente): JsonResponse
    {
        try {
            $mensajes = $asistente->preguntar(
                $request->user('paciente'),
                $request->validated('texto'),
                $request->validated('conversacion_id'),
            );
        } catch (AsistenteNoDisponibleException $e) {
            report($e);

            return response()->json(['message' => __('Ahora no puedo responderte. Consúltalo con tu médico o farmacéutico.')], 503);
        }

        return response()->json([
            'conversacion_id' => $mensajes[0]->conversacion_id,
            'mensajes' => array_map(AsistentePaciente::presentar(...), $mensajes),
        ]);
    }

    /**
     * Empieza una conversación nueva; la anterior queda en "Conversaciones anteriores".
     */
    public function nueva(Request $request, AsistentePaciente $asistente): RedirectResponse
    {
        $conversacion = $asistente->nuevaConversacion($request->user('paciente'));

        return redirect()->route('paciente.asistente', ['c' => $conversacion->id]);
    }
}
