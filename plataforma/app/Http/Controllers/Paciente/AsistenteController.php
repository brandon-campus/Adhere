<?php

namespace App\Http\Controllers\Paciente;

use App\Exceptions\AsistenteNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\MensajeAsistenteRequest;
use App\Models\Tratamiento;
use App\Services\AsistentePaciente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pestaña Asistente (PRD §5.4): chat con el asistente automático.
 * La pantalla se pinta en Blade; los mensajes se envían a un endpoint JSON desde Alpine.
 * Una sola conversación por paciente: se abre con sus últimos mensajes y los anteriores se piden por páginas.
 */
class AsistenteController extends Controller
{
    public function index(Request $request, AsistentePaciente $asistente): View
    {
        $paciente = $request->user('paciente');
        $pagina = $asistente->pagina($paciente);

        return view('paciente.asistente', [
            'mensajes' => $pagina['mensajes']->map(AsistentePaciente::presentar(...))->all(),
            'hayMas' => $pagina['hay_mas'],
            'medicamentos' => $paciente->tratamientos()
                ->enSeguimiento()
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

    /**
     * "Ver mensajes anteriores": la página anterior al mensaje indicado (?antes=id).
     */
    public function anteriores(Request $request, AsistentePaciente $asistente): JsonResponse
    {
        $request->validate(['antes' => ['required', 'integer', 'min:1']]);

        $pagina = $asistente->pagina($request->user('paciente'), $request->integer('antes'));

        return response()->json([
            'mensajes' => $pagina['mensajes']->map(AsistentePaciente::presentar(...))->all(),
            'hay_mas' => $pagina['hay_mas'],
        ]);
    }

    public function store(MensajeAsistenteRequest $request, AsistentePaciente $asistente): JsonResponse
    {
        try {
            $mensajes = $asistente->preguntar($request->user('paciente'), $request->validated('texto'));
        } catch (AsistenteNoDisponibleException $e) {
            // Solo el mensaje (sin traza): la traza podría incluir la pregunta del paciente como argumento.
            Log::warning($e->getMessage(), ['paciente_id' => $request->user('paciente')->id]);

            return response()->json(['message' => __('Ahora no puedo responderte. Inténtalo de nuevo o consúltalo con tu profesional sanitario.')], 503);
        }

        return response()->json([
            'mensajes' => array_map(AsistentePaciente::presentar(...), $mensajes),
        ]);
    }
}
