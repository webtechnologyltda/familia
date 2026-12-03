<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class FinancialPaymentMethodChart extends ApexChartWidget
{
    use UsesFinancialDashboardData;

    protected static ?string $chartId = 'financialPaymentMethodChart';

    protected static ?int $sort = 6;

    #[\Override]
    protected function getHeading(): ?string
    {
        return 'Vendas por forma de pagamento';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function getOptions(): array
    {
        $data = $this->emptyChartData($this->financialData()->paymentMethodTotals($this->pageFilters ?? []));

        return [
            'chart' => [
                'type' => 'donut',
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
                '#14b8a6',
                '#32795e',
                '#da8748',
                '#8b5cf6',
                '#64748b',
            ],
            'plotOptions' => [
                'pie' => [
                    'donut' => [
                        'size' => '62%',
                    ],
                ],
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
