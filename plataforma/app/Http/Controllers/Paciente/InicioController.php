<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Services\Ajustes;
use App\Services\InicioPaciente;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, InicioPaciente $inicio, Ajustes $ajustes): View
    {
        $paciente = $request->user('paciente');
        $datos = $inicio->datos($paciente);

        // Enlace directo desde la notificación: /paciente/inicio?toma={id} abre "¿Tomaste…?".
        $tomaAbierta = $request->integer('toma') ?: null;
        $tomaAbierta = $tomaAbierta !== null && $paciente->tomas()->whereKey($tomaAbierta)->exists() ? $tomaAbierta : null;

        return view('paciente.inicio', [...$datos, 'paciente' => $paciente, 'tomaAbierta' => $tomaAbierta, 'videoTutorial' => $ajustes->get('video_tutorial_url')]);
    }
}
