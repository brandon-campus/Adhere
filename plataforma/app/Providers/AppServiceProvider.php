<?php

namespace App\Providers;

use App\Models\Alerta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.clinico.barra-lateral', function ($view): void {
            $usuario = auth()->user();

            $view->with('alertasPendientes', $usuario === null ? 0 : Alerta::query()
                ->whereNull('revisada_at')
                ->whereHas('paciente', fn (Builder $q): Builder => $q->visiblesPara($usuario))
                ->count());
        });
    }
}
