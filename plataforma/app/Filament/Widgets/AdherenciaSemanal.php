<?php

namespace App\Filament\Widgets;

use App\Services\Ajustes;
use App\Services\MetricasAdministracion;
use Filament\Widgets\ChartWidget;

class AdherenciaSemanal extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Adherencia global por semana';

    protected ?string $description = 'Tomas tomadas ÷ tomas resueltas de todos los pacientes. Las líneas discontinuas son los umbrales del semáforo.';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '12';

    protected function getFilters(): ?array
    {
        return ['8' => '8 semanas', '12' => '12 semanas', '26' => '6 meses'];
    }

    protected function getData(): array
    {
        $semanas = in_array($this->filter, ['8', '12', '26'], true) ? (int) $this->filter : 12;
        $serie = app(MetricasAdministracion::class)->adherenciaSemanal($semanas);
        $ajustes = app(Ajustes::class);
        $umbral = fn (string $clave, string $color, string $etiqueta): array => [
            'label' => $etiqueta,
            'data' => array_fill(0, count($serie), $ajustes->entero($clave)),
            'borderColor' => $color,
            'borderDash' => [6, 4],
            'borderWidth' => 1.5,
            'pointRadius' => 0,
            'fill' => false,
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Adherencia (%)',
                    'data' => array_column($serie, 'porcentaje'),
                    'borderColor' => '#14284B',
                    'backgroundColor' => 'rgba(20, 40, 75, 0.08)',
                    'fill' => true,
                    'tension' => 0.3,
                    'spanGaps' => true,
                ],
                $umbral('umbral_buena', '#2EAD5B', 'Óptima'),
                $umbral('umbral_mejorable', '#F5A623', 'Moderada'),
            ],
            'labels' => array_map(fn (array $punto): string => $punto['semana']->format('d/m'), $serie),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['y' => ['min' => 0, 'max' => 100, 'ticks' => ['stepSize' => 20]]],
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 12]]],
        ];
    }
}
