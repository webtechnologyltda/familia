<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use App\Support\Financeiro\CategoryBadge;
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
        $data = $this->financialData()->categoryBreakdown($this->pageFilters ?? []);
        $data = $data ?: [['label' => 'Sem dados', 'color' => null, 'amount' => 0]];

        return [
            'chart' => [
                'type' => 'pie',
                'height' => 320,
                'toolbar' => ['show' => false],
            ],
            'labels' => array_map(fn (array $category) => e($category['label']), $data),
            'series' => array_column($data, 'amount'),
            'legend' => [
                'position' => 'bottom',
                'horizontalAlign' => 'center',
            ],
            'dataLabels' => [
                'enabled' => true,
            ],
            'colors' => array_map(fn (array $category) => CategoryBadge::color($category['color']), $data),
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
