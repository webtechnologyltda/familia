<?php

namespace App\Filament\Widgets;

use App\Models\Campista;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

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

    protected function getOptions(): array
    {
        $totals = Campista::query()->select('form_data->cidade as city', 'form_data->estado as state')
            ->selectRaw('count(*) as total')->groupBy('city', 'state')->get()
            ->groupBy(function ($row): string {
                $city = trim((string) $row->city);
                $state = trim((string) $row->state);

                return $city === '' ? 'Cidade não informada' : $city.($state === '' ? '' : ', '.mb_strtoupper($state));
            })->map->sum('total')->sortDesc();

        return [
            'chart' => ['type' => 'bar', 'height' => max(310, 45 + $totals->count() * 32), 'fontFamily' => 'DM Sans, sans-serif', 'toolbar' => ['show' => false]],
            'series' => [['name' => 'Famílias', 'data' => $totals->map(fn ($count, $city) => ['x' => $city, 'y' => (int) $count])->values()->all()]],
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
