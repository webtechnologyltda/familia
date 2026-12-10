<?php

namespace App\Filament\Widgets;

use App\Support\Dashboard\FamilyDashboardData;
use Illuminate\Contracts\View\View;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Livewire\Attributes\Computed;

class InscriptionsByCityChart extends ApexChartWidget
{
    protected static ?string $chartId = 'inscricoesPorCidade';

    protected static ?string $heading = 'Inscrições por cidade';

    protected static bool $darkMode = false;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_any_campista') ?? false;
    }

    #[Computed]
    public function origins(): array
    {
        abort_unless(static::canView(), 403);

        return app(FamilyDashboardData::class)->registrationOrigins();
    }

    public function render(): View
    {
        $origins = $this->origins;

        return view('filament.widgets.registration-origins', [
            'points' => array_values(array_filter($origins['cities'], fn (array $city): bool => $city['lat'] !== null && $city['lng'] !== null)),
            'unmapped' => $origins['unmapped'],
        ]);
    }

    protected function getOptions(): array
    {
        $cities = $this->origins['cities'];

        return [
            'chart' => ['type' => 'bar', 'height' => max(310, 45 + count($cities) * 32), 'fontFamily' => 'DM Sans, sans-serif', 'toolbar' => ['show' => false]],
            'series' => [['name' => 'Famílias', 'data' => array_map(fn (array $city): array => [
                'x' => $city['city'].($city['state'] === '' ? '' : ', '.$city['state']),
                'y' => $city['total'],
            ], $cities)]],
            'colors' => ['#32795e'],
            'plotOptions' => ['bar' => ['horizontal' => true, 'borderRadius' => 4, 'barHeight' => '58%', 'dataLabels' => ['position' => 'top']]],
            'dataLabels' => ['enabled' => true, 'textAnchor' => 'start', 'offsetX' => 5, 'style' => ['colors' => ['#173d32']]],
            'grid' => ['borderColor' => '#e1e7e2', 'strokeDashArray' => 3, 'padding' => ['right' => 22]],
            'yaxis' => ['labels' => ['maxWidth' => 165]],
            'xaxis' => ['decimalsInFloat' => 0],
            'noData' => ['text' => 'Nenhuma família inscrita'],
        ];
    }
}
