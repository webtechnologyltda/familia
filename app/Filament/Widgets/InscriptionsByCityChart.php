<?php

namespace App\Filament\Widgets;

use App\Models\Campista;
use Filament\Widgets\ChartWidget;

class InscriptionsByCityChart extends ChartWidget
{
    protected ?string $heading = 'Inscrições por cidade';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_any_campista') ?? false;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $totals = Campista::query()->select('form_data->cidade as category')
            ->selectRaw('COUNT(*) as total')->groupBy('category')->pluck('total', 'category');

        return [
            'labels' => $totals->keys()->all(),
            'datasets' => [['label' => 'Famílias', 'data' => $totals->values()->all()]],
        ];
    }
}
