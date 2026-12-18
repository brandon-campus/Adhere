<?php

use App\Http\Controllers\Clinico\AlertaController;
use App\Http\Controllers\Clinico\CambioPasswordController;
use App\Http\Controllers\Clinico\ImpresionController;
use App\Http\Controllers\Clinico\InvitacionController;
use App\Http\Controllers\Clinico\MedicamentoPacienteController;
use App\Http\Controllers\Clinico\PacienteController;
use App\Http\Controllers\Clinico\SesionController;
use App\Http\Controllers\Clinico\TratamientoIndicadoController;
use App\Http\Controllers\Clinico\TratamientoPacienteController;
use App\Http\Controllers\Paciente\AdherenciaController;
use App\Http\Controllers\Paciente\AsistenteController;
use App\Http\Controllers\Paciente\CambioPinController;
use App\Http\Controllers\Paciente\EnfermedadController;
use App\Http\Controllers\Paciente\InicioController;
use App\Http\Controllers\Paciente\OnboardingController;
use App\Http\Controllers\Paciente\PerfilController;
use App\Http\Controllers\Paciente\PrivacidadController;
use App\Http\Controllers\Paciente\RegistroDiarioController;
use App\Http\Controllers\Paciente\SesionController as SesionPacienteController;
use App\Http\Controllers\Paciente\SuplementoController;
use App\Http\Controllers\Paciente\SuscripcionPushController;
use App\Http\Controllers\Paciente\TomaController;
use App\Http\Controllers\Paciente\TratamientoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/paciente');

/*
| App del paciente (PWA, móvil).
*/
Route::prefix('paciente')->name('paciente.')->middleware('paciente.dispositivo')->group(function (): void {
    Route::get('/', fn () => redirect()->route(auth('paciente')->check() ? 'paciente.inicio' : 'paciente.bienvenida'));

    Route::middleware('guest:paciente')->group(function (): void {
        Route::get('bienvenida', [OnboardingController::class, 'bienvenida'])->name('bienvenida');
        Route::get('aviso-legal', [OnboardingController::class, 'avisoLegal'])->name('aviso-legal');
        Route::post('aviso-legal', [OnboardingController::class, 'aceptarAviso'])->name('aviso-legal.store');
        Route::get('registro/perfil', [OnboardingController::class, 'perfil'])->name('registro.perfil');
        Route::post('registro/perfil', [OnboardingController::class, 'guardarPerfil'])->middleware('throttle:10,1')->name('registro.perfil.store');
        Route::get('registro/configuracion', [OnboardingController::class, 'configuracion'])->name('registro.configuracion');
        Route::post('registro/configuracion', [OnboardingController::class, 'guardarConfiguracion'])->name('registro.configuracion.store');
        Route::get('iniciar-sesion', [SesionPacienteController::class, 'create'])->name('login');
        Route::post('iniciar-sesion', [SesionPacienteController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth:paciente', 'pin.cambiado', 'politica.aceptada'])->group(function (): void {
        Route::get('cambiar-pin', [CambioPinController::class, 'edit'])->name('pin.edit');
        Route::put('cambiar-pin', [CambioPinController::class, 'update'])->name('pin.update');
        Route::get('privacidad', [PrivacidadController::class, 'edit'])->name('privacidad.edit');
        Route::post('privacidad', [PrivacidadController::class, 'update'])->name('privacidad.update');
        Route::get('instalar', [OnboardingController::class, 'instalar'])->name('instalar');
        Route::get('inicio', InicioController::class)->name('inicio');
        Route::post('tomas/{toma}/tomada', [TomaController::class, 'tomada'])->name('tomas.tomada');
        Route::post('tratamientos/{tratamiento}/a-demanda', [TomaController::class, 'aDemanda'])->name('tomas.a-demanda');
        Route::get('tomas/{toma}/barreras', [TomaController::class, 'barreras'])->name('tomas.barreras');
        Route::post('tomas/{toma}/barreras', [TomaController::class, 'guardarBarreras'])->name('tomas.barreras.store');
        Route::get('tomas/{toma}/barreras/resultado', [TomaController::class, 'resultado'])->name('tomas.barreras.resultado');
        // Todas las tomas del día a la vez (aviso "Una vez al día").
        Route::get('registro-diario', [RegistroDiarioController::class, 'create'])->name('registro-diario');
        Route::post('registro-diario', [RegistroDiarioController::class, 'store'])->name('registro-diario.store');
        Route::get('registro-diario/resultado', [RegistroDiarioController::class, 'resultado'])->name('registro-diario.resultado');
        Route::get('adherencia', AdherenciaController::class)->name('adherencia');

        Route::get('tratamiento', [TratamientoController::class, 'index'])->name('tratamiento');
        Route::put('tratamientos/{tratamiento}/inventario', [TratamientoController::class, 'inventario'])->name('tratamientos.inventario');
        Route::put('tratamientos/{tratamiento}/pauta', [TratamientoController::class, 'pauta'])->name('tratamientos.pauta');

        Route::post('suplementos', [SuplementoController::class, 'store'])->name('suplementos.store');
        Route::delete('suplementos/{suplemento}', [SuplementoController::class, 'destroy'])->name('suplementos.destroy');

        Route::get('asistente', [AsistenteController::class, 'index'])->name('asistente');
        Route::post('asistente/mensajes', [AsistenteController::class, 'store'])->middleware('throttle:20,1')->name('asistente.mensajes.store');
        Route::get('asistente/mensajes', [AsistenteController::class, 'anteriores'])->middleware('throttle:60,1')->name('asistente.mensajes.index');

        Route::get('enfermedad', EnfermedadController::class)->name('enfermedad');

        Route::get('perfil', [PerfilController::class, 'show'])->name('perfil');
        Route::put('perfil/datos', [PerfilController::class, 'datos'])->name('perfil.datos');
        Route::put('perfil/ajustes', [PerfilController::class, 'ajustes'])->name('perfil.ajustes');
        Route::post('perfil/tratamientos', [PerfilController::class, 'anadirTratamiento'])->name('perfil.tratamientos.store');
        Route::delete('perfil/tratamientos/{tratamiento}', [PerfilController::class, 'retirarTratamiento'])->name('perfil.tratamientos.destroy');
        Route::post('perfil/eliminacion', [PerfilController::class, 'solicitarEliminacion'])->name('perfil.eliminacion');

        Route::post('push/suscripcion', [SuscripcionPushController::class, 'store'])->name('push.store');
        Route::delete('push/suscripcion', [SuscripcionPushController::class, 'destroy'])->name('push.destroy');

        Route::post('salir', [SesionPacienteController::class, 'destroy'])->name('logout');
    });
});

/*
| Panel clínico (escritorio): médicos y enfermería.
*/
Route::prefix('clinico')->name('clinico.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        // Invitación por correo: enlace de un solo uso (72 h) para crear la contraseña.
        Route::get('invitacion/{token}', [InvitacionController::class, 'show'])->name('invitacion.show');
        Route::post('invitacion', [InvitacionController::class, 'store'])->middleware('throttle:10,1')->name('invitacion.store');
        Route::get('login', [SesionController::class, 'create'])->name('login');
        Route::post('login', [SesionController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth:web', 'profesional.activo'])->group(function (): void {
        Route::post('logout', [SesionController::class, 'destroy'])->name('logout');
        Route::get('cambiar-password', [CambioPasswordController::class, 'edit'])->name('password.edit');
        Route::put('cambiar-password', [CambioPasswordController::class, 'update'])->name('password.update');

        Route::middleware('password.cambiada')->group(function (): void {
            Route::redirect('/', '/clinico/pacientes');
            // Hojas para imprimir (sin datos de salud).
            Route::get('impresion/credenciales/{token}', [ImpresionController::class, 'credenciales'])->name('impresion.credenciales');
            Route::get('impresion/registro/{paciente:codigo}', [ImpresionController::class, 'registroPaciente'])->name('impresion.registro-paciente');
            Route::get('pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
            Route::post('pacientes', [PacienteController::class, 'store'])->name('pacientes.store');
            Route::get('pacientes/codigo-nuevo', [PacienteController::class, 'codigo'])->name('pacientes.codigo');
            Route::get('alertas', [AlertaController::class, 'index'])->name('alertas.index');
            Route::patch('alertas/{alerta}/revisar', [AlertaController::class, 'revisar'])->name('alertas.revisar');
            Route::get('pacientes/{paciente:codigo}/tratamiento-indicado', [TratamientoIndicadoController::class, 'edit'])->name('pacientes.tratamiento.edit');
            Route::put('pacientes/{paciente:codigo}/tratamiento-indicado', [TratamientoIndicadoController::class, 'update'])->name('pacientes.tratamiento.update');
            Route::get('pacientes/{paciente:codigo}/anadido', [TratamientoIndicadoController::class, 'anadido'])->name('pacientes.anadido');
            Route::get('pacientes/{paciente:codigo}/tratamiento', [TratamientoPacienteController::class, 'edit'])->name('pacientes.tratamiento-actual.edit');
            Route::put('pacientes/{paciente:codigo}/tratamiento', [TratamientoPacienteController::class, 'update'])->name('pacientes.tratamiento-actual.update');
            // Tabla de tratamiento de la ficha: un medicamento cada vez.
            Route::scopeBindings()->group(function (): void {
                Route::get('pacientes/{paciente:codigo}/medicamentos/nuevo', [MedicamentoPacienteController::class, 'create'])->name('pacientes.medicamentos.create');
                Route::post('pacientes/{paciente:codigo}/medicamentos', [MedicamentoPacienteController::class, 'store'])->name('pacientes.medicamentos.store');
                Route::get('pacientes/{paciente:codigo}/medicamentos/{tratamiento}', [MedicamentoPacienteController::class, 'edit'])->name('pacientes.medicamentos.edit');
                Route::put('pacientes/{paciente:codigo}/medicamentos/{tratamiento}', [MedicamentoPacienteController::class, 'update'])->name('pacientes.medicamentos.update');
                Route::delete('pacientes/{paciente:codigo}/medicamentos/{tratamiento}', [MedicamentoPacienteController::class, 'destroy'])->name('pacientes.medicamentos.destroy');
                Route::patch('pacientes/{paciente:codigo}/medicamentos/{tratamiento}/seguimiento', [MedicamentoPacienteController::class, 'seguimiento'])->name('pacientes.medicamentos.seguimiento');
            });
            Route::get('pacientes/{paciente:codigo}', [PacienteController::class, 'show'])->name('pacientes.show');
            Route::post('pacientes/{paciente:codigo}/pin', [PacienteController::class, 'restablecerPin'])->middleware('throttle:10,1')->name('pacientes.pin.restablecer');
            Route::post('pacientes/{paciente:codigo}/notas', [PacienteController::class, 'guardarNota'])->name('pacientes.notas.store');
        });
    });
});
