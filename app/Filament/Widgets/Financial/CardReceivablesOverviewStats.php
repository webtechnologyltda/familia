<?php

namespace App\Filament\Widgets\Financial;

use App\Filament\Pages\FinancialDashboard;
use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CardReceivablesOverviewStats extends StatsOverviewWidget
{
    use UsesFinancialDashboardData;

    public static function canView(): bool
    {
        return parent::canView() && FinancialDashboard::canAccess()
            && RecebimentoCartaoResource::canViewAny();
    }

    protected int|array|null $columns = ['default' => 1, '@lg' => 2, '@5xl' => 4];

    protected ?string $heading = 'Recebíveis do cartão';

    protected ?string $description = 'Agenda dos repasses da maquininha pelo vencimento previsto.';

    protected ?string $pollingInterval = '30s';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected function getStats(): array
    {
        $summary = $this->cardReceivableData()->receivablesSummary($this->pageFilters ?? []);

        return [
            Stat::make('A receber', $this->money($summary['expected_amount']))
                ->description($summary['expected_count'].' repasses previstos')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('warning'),
            Stat::make('Vencido', $this->money($summary['overdue_amount']))
                ->description($summary['overdue_count'].' vencidos; '.$summary['manual_pending_count'].' manuais pendentes')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($summary['overdue_amount'] > 0 ? 'danger' : 'gray'),
            Stat::make('Próximos 30 dias', $this->money($summary['due_30_days_amount']))
                ->description($summary['due_30_days_count'].' repasses no período')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),
            Stat::make('Recebido da maquininha', $this->money($summary['received_amount']))
                ->description($summary['received_count'].' repasses já no caixa')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
