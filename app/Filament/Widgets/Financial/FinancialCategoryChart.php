<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class FinancialCategoryChart extends ApexChartWidget
{
    use UsesFinancialDashboardData;

    protected static ?string $chartId = 'financialCategoryChart';

    protected static ?int $sort = 5;

    #[\Override]
    protected function getHeading(): ?string
    {
        return 'Valores por categoria';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function getOptions(): array
    {
        $data = $this->emptyChartData($this->financialData()->categoryTotals($this->pageFilters ?? []));

        return [
            'chart' => [
                'type' => 'pie',
                'height' => 320,
                'toolbar' => ['show' => false],
            ],
            'labels' => array_keys($data),
            'series' => array_values($data),
            'legend' => [
                'position' => 'bottom',
                'horizontalAlign' => 'center',
            ],
            'dataLabels' => [
                'enabled' => true,
            ],
            'colors' => [
                '#8b5cf6',
                '#8093b8',
                '#32795e',
                '#da8748',
                '#b96965',
                '#14b8a6',
                '#eab308',
                '#64748b',
            ],
            'stroke' => [
                'width' => 2,
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return $this->currencyPieJsOptions();
    }
}
