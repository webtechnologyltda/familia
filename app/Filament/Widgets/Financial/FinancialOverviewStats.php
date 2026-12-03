<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancialOverviewStats extends StatsOverviewWidget
{
    use UsesFinancialDashboardData;

    protected int|array|null $columns = ['default' => 1, '@lg' => 2, '@5xl' => 4];

    protected ?string $heading = 'Resumo financeiro';

    protected ?string $description = 'Somente valores efetivamente recebidos ou pagos no período filtrado.';

    protected static ?int $sort = 1;

    #[\Override]
    protected function getStats(): array
    {
        $summary = $this->cardReceivableData()->cashSummary($this->pageFilters ?? []);

        return [
            Stat::make('Receitas em caixa', $this->money($summary['revenue']))
                ->description('Inclui apenas repasses de cartão recebidos')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Despesas', $this->money($summary['expenses']))
                ->description('Saídas registradas')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('Doações', $this->money($summary['donations']))
                ->description('Entradas classificadas como doação')
                ->descriptionIcon('heroicon-m-gift')
                ->color('info'),
            Stat::make('Saldo em caixa', $this->money($summary['balance']))
                ->description($summary['entries'].' movimentações realizadas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($summary['balance'] >= 0 ? 'success' : 'danger'),
        ];
    }
}
