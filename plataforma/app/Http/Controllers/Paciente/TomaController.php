<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Enums\Vista;
use App\Exceptions\TomaDuplicadaException;
use App\Exceptions\TomaNoRegistrableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\BarrerasRequest;
use App\Models\Barrera;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\RegistroDeTomas;
use App\Support\Momentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registro de tomas desde la app: "Sí" y "No la tomé" (pantalla de barreras, PRD §5.2.1).
 */
class TomaController extends Controller
{
    /**
     * Número máximo de barreras en la vista sencilla.
     */
    public const MAX_BARRERAS_SIMPLE = 6;

    public function tomada(Request $request, Toma $toma, RegistroDeTomas $registro): RedirectResponse
    {
        $this->asegurarPropia($request, $toma);

        // "He olvidado una toma" (pestaña Tratamiento) registra una toma tardía y vuelve allí.
        $desdeTratamiento = $request->input('volver') === 'tratamiento';
        $destino = $desdeTratamiento
            ? route('paciente.tratamiento', ['t' => $toma->tratamiento_id])
            : route('paciente.inicio');
        $origen = $desdeTratamiento ? OrigenToma::Tardia : OrigenToma::App;
        $yaTomada = $toma->estado === EstadoToma::Tomada;

        try {
            $registro->marcarTomada($toma, $request->user('paciente'), $origen, confirmarDuplicado: $request->boolean('confirmar'));
        } catch (TomaDuplicadaException $e) {
            return redirect()->route('paciente.inicio')->with('duplicado', ['toma' => $toma->id, 'aviso' => self::avisoYaRegistrada($e->registrada)]);
        } catch (TomaNoRegistrableException $e) {
            return redirect($destino)->with('aviso', $e->getMessage());
        }

        if ($yaTomada) {
            return redirect($destino)->with('estado', __(':medicamento: toma extra registrada a las :hora.', [
                'medicamento' => $toma->tratamiento->farmaco->nombre_comercial,
                'hora' => now()->format('H:i'),
            ]));
        }

        return redirect($destino)->with('estado', __(':medicamento registrada a las :hora.', [
            'medicamento' => $toma->tratamiento->farmaco->nombre_comercial,
            'hora' => now()->format('H:i'),
        ]));
    }

    /**
     * Medicamento a demanda: el paciente registra una toma en cualquier momento desde "Registrar toma".
     */
    public function aDemanda(Request $request, Tratamiento $tratamiento, RegistroDeTomas $registro): RedirectResponse
    {
        $paciente = $request->user('paciente');
        abort_unless($tratamiento->paciente_id === $paciente->id, 404);

        try {
            $registro->registrarADemanda($tratamiento, $paciente);
        } catch (TomaNoRegistrableException $e) {
            return redirect()->route('paciente.inicio')->with('aviso', $e->getMessage());
        }

        return redirect()->route('paciente.inicio')->with('estado', __(':medicamento registrada a las :hora.', [
            'medicamento' => $tratamiento->farmaco->nombre_comercial,
            'hora' => now()->format('H:i'),
        ]));
    }

    public function barreras(Request $request, Toma $toma, RegistroDeTomas $registro): View|RedirectResponse
    {
        $this->asegurarPropia($request, $toma);

        try {
            $registro->asegurarRegistrable($toma);
        } catch (TomaNoRegistrableException $e) {
            return redirect()->route('paciente.inicio')->with('aviso', $e->getMessage());
        }

        $sencilla = $request->user('paciente')->vista === Vista::Simple;

        return view('paciente.barreras.create', [
            'toma' => $toma->load('tratamiento.farmaco'),
            'barreras' => Barrera::query()
                ->where('activa', true)
                ->when($sencilla, fn ($q) => $q->where('en_vista_simple', true)->limit(self::MAX_BARRERAS_SIMPLE))
                ->orderBy('orden')
                ->get(),
            'sencilla' => $sencilla,
        ]);
    }

    public function guardarBarreras(BarrerasRequest $request, Toma $toma, RegistroDeTomas $registro): RedirectResponse
    {
        $this->asegurarPropia($request, $toma);

        try {
            $registro->marcarNoTomada($toma, $request->user('paciente'), $request->validated('barreras') ?? [], $request->validated('otro'));
        } catch (TomaNoRegistrableException $e) {
            return redirect()->route('paciente.inicio')->with('aviso', $e->getMessage());
        }

        return redirect()->route('paciente.tomas.barreras.resultado', $toma);
    }

    public function resultado(Request $request, Toma $toma): View|RedirectResponse
    {
        $this->asegurarPropia($request, $toma);

        if ($toma->estado !== EstadoToma::NoTomada) {
            return redirect()->route('paciente.inicio');
        }

        return view('paciente.barreras.resultado', [
            'toma' => $toma->load(['tratamiento.farmaco', 'reportesBarrera.barrera']),
        ]);
    }

    /**
     * Aviso único antes de registrar otra toma, tanto si esa toma ya está registrada como si hubo
     * otra del mismo medicamento hace pocos minutos: "Ya has registrado la toma de esta mañana de…".
     */
    public static function avisoYaRegistrada(Toma $registrada): string
    {
        $medicamento = $registrada->tratamiento->farmaco->nombre_comercial;

        return match (Momentos::deHora($registrada->programada_para->format('H:i'))) {
            'manana' => __('Ya has registrado la toma de esta mañana de :medicamento. ¿Seguro que quieres registrar otra?', ['medicamento' => $medicamento]),
            'tarde' => __('Ya has registrado la toma de esta tarde de :medicamento. ¿Seguro que quieres registrar otra?', ['medicamento' => $medicamento]),
            default => __('Ya has registrado la toma de esta noche de :medicamento. ¿Seguro que quieres registrar otra?', ['medicamento' => $medicamento]),
        };
    }

    /**
     * Una toma solo la registra su propio paciente. Para cualquier otro, no existe.
     */
    private function asegurarPropia(Request $request, Toma $toma): void
    {
        abort_unless($toma->tratamiento->paciente_id === $request->user('paciente')->id, 404);
    }
}
