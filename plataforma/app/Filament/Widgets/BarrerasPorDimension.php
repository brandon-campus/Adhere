<?php

namespace App\Filament\Widgets;

use App\Enums\DimensionOms;
use App\Services\MetricasAdministracion;
use Filament\Widgets\ChartWidget;

class BarrerasPorDimension extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Barreras reportadas por dimensión OMS';

    protected ?string $description = 'Motivos que dan los pacientes cuando no toman una dosis.';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '90';

    protected function getFilters(): ?array
    {
        return ['30' => 'Últimos 30 días', '90' => 'Últimos 90 días', '365' => 'Último año'];
    }

    protected function getData(): array
    {
        $dias = in_array($this->filter, ['30', '90', '365'], true) ? (int) $this->filter : 90;
        $conteo = app(MetricasAdministracion::class)->barrerasPorDimension(now()->subDays($dias)->startOfDay(), now());

        $etiquetas = array_map(
            fn (string $dimension): string => DimensionOms::tryFrom($dimension)?->etiqueta() ?? 'Otro motivo',
            array_keys($conteo),
        );

        return [
            'datasets' => [[
                'label' => 'Reportes',
                'data' => array_values($conteo),
                'backgroundColor' => ['#14284B', '#F5A623', '#2EAD5B', '#3B82F6', '#E0393E', '#9CA3AF'],
                'borderRadius' => 4,
            ]],
            'labels' => $etiquetas,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}
