<?php

use App\Http\Controllers\Clinico\CambioPasswordController;
use App\Http\Controllers\Clinico\PacienteController;
use App\Http\Controllers\Clinico\SesionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
| Panel clínico (escritorio): médicos y enfermería.
*/
Route::prefix('clinico')->name('clinico.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('login', [SesionController::class, 'create'])->name('login');
        Route::post('login', [SesionController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth:web', 'profesional.activo'])->group(function (): void {
        Route::post('logout', [SesionController::class, 'destroy'])->name('logout');
        Route::get('cambiar-password', [CambioPasswordController::class, 'edit'])->name('password.edit');
        Route::put('cambiar-password', [CambioPasswordController::class, 'update'])->name('password.update');

        Route::middleware('password.cambiada')->group(function (): void {
            Route::redirect('/', '/clinico/pacientes');
            Route::get('pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
        });
    });
});
