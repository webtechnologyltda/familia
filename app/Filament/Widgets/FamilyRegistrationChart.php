<?php

namespace App\Filament\Widgets;

use App\Support\Dashboard\FamilyDashboardData;
use App\Support\Tribes\TribeColor;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Livewire\Attributes\Locked;

class FamilyRegistrationChart extends ApexChartWidget
{
    private const PALETTE = ['#32795e', '#da8748', '#8093b8', '#b96965', '#718560', '#173d32', '#ff9b67'];

    public const HEADINGS = [
        'trend' => 'Inscrições por dia',
        'checkins' => 'Check-in das famílias',
        'tribes' => 'Distribuição por tribo',
        'shirts' => 'Camisetas por tamanho',
        'ages' => 'Integrantes por faixa etária',
        'retreats' => 'Participação anterior em retiros ou acampamentos',
        'communities' => 'Paróquias e comunidades',
    ];

    #[Locked]
    public string $metric = 'trend';

    protected static bool $darkMode = false;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_any_campista') ?? false;
    }

    public function getColumnSpan(): int|string|array
    {
        return $this->metric === 'communities' ? 'full' : parent::getColumnSpan();
    }

    protected function getChartId(): string
    {
        return 'family-registration-'.$this->metric;
    }

    protected function getHeading(): string
    {
        return self::HEADINGS[$this->metric];
    }

    protected function getSubheading(): string
    {
        return match ($this->metric) {
            'trend' => 'Novas inscrições de famílias nos últimos 30 dias, em todas as situações.',
            'checkins' => 'Chegada das famílias com inscrição paga.',
            'tribes' => 'Famílias com inscrição paga ou pendente, incluindo as que aguardam tribo.',
            default => 'Integrantes de famílias com inscrição paga ou pendente.',
        };
    }

    protected function getOptions(): array
    {
        abort_unless(static::canView() && ($this->metric !== 'checkins' || auth()->user()?->can('widget_family_checkins')), 403);

        $data = app(FamilyDashboardData::class);
        $options = [
            'chart' => ['type' => 'bar', 'height' => 310, 'fontFamily' => 'DM Sans, sans-serif', 'toolbar' => ['show' => false]],
            'colors' => self::PALETTE,
            'grid' => ['strokeDashArray' => 3, 'borderColor' => '#e1e7e2'],
            'noData' => ['text' => 'Sem dados para este gráfico'],
        ];

        if ($this->metric === 'trend') {
            $days = $data->registrationsByDay();
            $options['chart']['type'] = 'area';
            $options['series'] = [['name' => 'Famílias', 'data' => array_values($days)]];
            $options['xaxis'] = ['categories' => array_keys($days), 'tickAmount' => 5];
            $options['yaxis'] = ['min' => 0, 'decimalsInFloat' => 0];
            $options['stroke'] = ['width' => 3];
            $options['fill'] = ['type' => 'gradient', 'gradient' => [
                'gradientToColors' => ['#ff9b67'], 'type' => 'vertical',
                'opacityFrom' => 0.45, 'opacityTo' => 0.12, 'stops' => [0, 100],
            ]];
            $options['markers'] = ['size' => 3, 'colors' => ['#ff9b67'], 'strokeColors' => '#173d32'];
            $options['dataLabels'] = ['enabled' => false];

            return $options;
        }

        if ($this->metric === 'tribes') {
            $tribes = $data->tribes();
            $options['chart']['type'] = 'pie';
            $options['labels'] = $tribes->map(fn ($row) => e($row->cor ?: 'Sem tribo'))->all();
            $options['series'] = $tribes->map(fn ($row) => (int) $row->total)->all();
            $options['colors'] = $tribes->map(fn ($row) => TribeColor::resolve($row->cor_hex, $row->cor))->all();
            $options['stroke'] = ['width' => 2, 'colors' => ['#f8f5ec']];
            $options['dataLabels'] = ['style' => ['colors' => array_map(
                fn (string $color): string => TribeColor::isLight($color) ? '#173d32' : '#ffffff',
                $options['colors'],
            )], 'dropShadow' => ['enabled' => false]];
            $options['legend'] = ['position' => 'bottom'];

            return $options;
        }

        $checkIns = $this->metric === 'checkins';
        $counts = $checkIns ? $data->checkIns() : $data->memberDistributions()[$this->metric];
        // Keep colors independent of ranking when the dashboard refreshes.
        $labels = array_keys($counts);
        sort($labels, SORT_NATURAL | SORT_FLAG_CASE);
        $positions = array_flip($labels);
        $colors = [];
        $points = [];
        foreach ($counts as $label => $count) {
            $colors[] = match ($label) {
                'Aguardando chegada', 'Primeira participação' => '#da8748',
                'Presença confirmada', 'Já participou' => '#32795e',
                'Não informado', 'Não informada' => '#87928a',
                default => self::PALETTE[$positions[$label] % count(self::PALETTE)],
            };
            $points[] = ['x' => e((string) $label), 'y' => $count];
        }

        $options['colors'] = $colors ?: self::PALETTE;
        $options['legend'] = ['show' => false];
        $options['dataLabels'] = ['style' => ['colors' => ['#173d32']], 'background' => [
            'enabled' => true, 'foreColor' => '#ffffff', 'borderWidth' => 0, 'borderRadius' => 3,
        ]];
        $options['chart']['height'] = max(310, 55 + 34 * count($points));
        $options['series'] = [['name' => ($checkIns || $this->metric === 'communities') ? 'Famílias' : 'Integrantes', 'data' => $points]];
        $options['plotOptions'] = ['bar' => ['distributed' => true, 'horizontal' => true, 'borderRadius' => 4, 'barHeight' => '58%']];
        $options['xaxis'] = ['decimalsInFloat' => 0];
        $options['yaxis'] = ['labels' => ['maxWidth' => $this->metric === 'communities' ? 240 : 150]];

        return $options;
    }
}
