<?php

namespace App\Providers;

use App\Services\Asistente\ProveedorAsistente;
use App\Services\Asistente\ProveedorSimulado;
use App\Services\Asistente\ProveedorWebhook;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProveedorAsistente::class, fn (): ProveedorAsistente => match (config('adhere.asistente.driver')) {
            'mock' => new ProveedorSimulado,
            'webhook' => new ProveedorWebhook(
                (string) config('adhere.asistente.webhook_url'),
                (int) config('adhere.asistente.webhook_segundos_espera'),
            ),
            default => throw new InvalidArgumentException('Driver del asistente desconocido: '.config('adhere.asistente.driver')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
