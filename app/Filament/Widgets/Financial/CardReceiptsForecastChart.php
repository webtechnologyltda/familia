<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Pages\FinancialDashboard;
use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class CardReceiptsForecastChart extends ApexChartWidget
{
    use UsesFinancialDashboardData;

    public static function canView(): bool
    {
        return parent::canView() && FinancialDashboard::canAccess()
            && RecebimentoCartaoResource::canViewAny();
    }

    protected static ?string $chartId = 'cardReceiptsForecastChart';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected function getHeading(): ?string
    {
        return 'Agenda de repasses do cartão';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function getOptions(): array
    {
        $forecast = $this->cardReceivableData()->forecast($this->pageFilters ?? []);

        if ($forecast === []) {
            $forecast = ['Sem dados' => ['expected' => 0, 'received' => 0]];
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 330,
                'toolbar' => ['show' => false],
                'stacked' => false,
            ],
            'series' => [
                ['name' => 'A receber', 'data' => array_column($forecast, 'expected')],
                ['name' => 'Recebido', 'data' => array_column($forecast, 'received')],
            ],
            'xaxis' => ['categories' => array_keys($forecast)],
            'yaxis' => ['min' => 0, 'decimalsInFloat' => 0],
            'plotOptions' => [
                'bar' => ['borderRadius' => 4, 'columnWidth' => '60%'],
            ],
            'dataLabels' => ['enabled' => false],
            'colors' => ['#f59e0b', '#32795e'],
            'grid' => ['borderColor' => '#e5e7eb', 'strokeDashArray' => 4],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return $this->currencyYAxisJsOptions();
    }
}
