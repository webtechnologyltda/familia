<?php

namespace App\Filament\Widgets;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use Filament\Widgets\ChartWidget;

class VlvFormDataChart extends ChartWidget
{
    protected ?string $heading = 'Situação das inscrições';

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
        $totals = Campista::query()->select('status as category')
            ->selectRaw('COUNT(*) as total')->groupBy('category')->pluck('total', 'category');

        return [
            'labels' => $totals->keys()->map(fn ($status) => StatusInscricao::from((int) $status)->getLabel())->all(),
            'datasets' => [['label' => 'Famílias', 'data' => $totals->values()->all()]],
        ];
    }
}
