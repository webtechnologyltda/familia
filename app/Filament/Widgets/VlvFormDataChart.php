<?php

namespace App\Filament\Widgets;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class VlvFormDataChart extends ApexChartWidget
{
    protected static ?string $chartId = 'situacaoInscricoes';

    protected static ?string $heading = 'Situação das inscrições';

    protected static bool $darkMode = false;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_any_campista') ?? false;
    }

    protected function getOptions(): array
    {
        $counts = Campista::query()->select('status as category')
            ->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'category');

        $points = [];
        foreach ([
            [StatusInscricao::Pago, '#32795e'],
            [StatusInscricao::Pendente, '#da8748'],
            [StatusInscricao::Espera, '#8093b8'],
            [StatusInscricao::Cancelado, '#b96965'],
        ] as [$status, $color]) {
            $points[] = ['x' => $status->getLabel(), 'y' => (int) $counts->get($status->value, 0), 'fillColor' => $color];
        }

        return [
            'chart' => ['type' => 'bar', 'height' => 310, 'fontFamily' => 'DM Sans, sans-serif', 'toolbar' => ['show' => false]],
            'series' => [['name' => 'Famílias', 'data' => $points]],
            'plotOptions' => ['bar' => ['borderRadius' => 5, 'columnWidth' => '48%', 'dataLabels' => ['position' => 'top']]],
            'dataLabels' => ['enabled' => true, 'offsetY' => -18, 'style' => ['colors' => ['#173d32']]],
            'grid' => ['borderColor' => '#e1e7e2', 'strokeDashArray' => 3, 'padding' => ['top' => 12]],
            'yaxis' => ['min' => 0, 'decimalsInFloat' => 0],
            'xaxis' => ['axisTicks' => ['show' => false]],
        ];
    }
}
