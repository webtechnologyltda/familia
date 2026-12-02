<?php

namespace App\Filament\Resources\LancamentoResource\Widgets;

use App\Support\Financeiro\CashFlowQuery;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsFinanceiro extends BaseWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->can('view_any_lancamento') ?? false;
    }

    protected ?string $pollingInterval = '60s';

    protected static ?string $label = 'Overview Caixa';

    protected function getStats(): array
    {
        $totals = app(CashFlowQuery::class)->totals();
        $money = fn ($value) => 'R$ '.number_format($value / 100, 2, ',', '.');

        return [
            Stat::make('Entradas', $money($totals['revenue'] + $totals['donations'])),
            Stat::make('Despesas', $money($totals['expenses'])),
            Stat::make('Saldo de caixa', $money($totals['balance'])),
            Stat::make('Cartão a receber', $money($totals['card_receivable'])),
        ];
    }
}
