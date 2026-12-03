<?php

namespace App\Support\Dashboard;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CardReceivableDashboardData
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{entries: int, revenue: int, donations: int, expenses: int, balance: int}
     */
    public function cashSummary(array $filters): array
    {
        $rows = $this->cashRows($filters, groupedByDate: false);
        $totals = $this->cashTotalsByType($rows);
        $revenue = $totals[TipoLacamento::Receita->value] ?? 0;
        $donations = $totals[TipoLacamento::Doacao->value] ?? 0;
        $expenses = $totals[TipoLacamento::Despesa->value] ?? 0;

        return [
            'entries' => $rows->sum(fn (object $row): int => (int) $row->entries),
            'revenue' => $revenue,
            'donations' => $donations,
            'expenses' => $expenses,
            'balance' => $revenue + $donations - $expenses,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, array{revenue: int, donations: int, expenses: int, balance: int}>
     */
    public function cashDailyFlow(array $filters): array
    {
        $flow = [];

        foreach ($this->cashRows($filters, groupedByDate: true) as $row) {
            $date = (string) $row->flow_date;
            $flow[$date] ??= ['revenue' => 0, 'donations' => 0, 'expenses' => 0, 'balance' => 0];
            $amount = (int) $row->amount;

            match ((int) $row->tipo) {
                TipoLacamento::Receita->value => $flow[$date]['revenue'] += $amount,
                TipoLacamento::Doacao->value => $flow[$date]['donations'] += $amount,
                TipoLacamento::Despesa->value => $flow[$date]['expenses'] += $amount,
                default => null,
            };

            $flow[$date]['balance'] = $flow[$date]['revenue'] + $flow[$date]['donations'] - $flow[$date]['expenses'];
        }

        ksort($flow);

        return collect($flow)
            ->mapWithKeys(fn (array $dailyFlow, string $date): array => [Carbon::parse($date)->format('d/m/Y') => $dailyFlow])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{expected_amount: int, expected_count: int, overdue_amount: int, overdue_count: int, due_30_days_amount: int, due_30_days_count: int, received_amount: int, received_count: int, manual_pending_count: int}
     */
    public function receivablesSummary(array $filters): array
    {
        $row = $this->receiptsQuery($filters)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN valor ELSE 0 END), 0) as expected_amount,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expected_count,
                COALESCE(SUM(CASE WHEN status = ? AND previsto_em < ? THEN valor ELSE 0 END), 0) as overdue_amount,
                SUM(CASE WHEN status = ? AND previsto_em < ? THEN 1 ELSE 0 END) as overdue_count,
                COALESCE(SUM(CASE WHEN status = ? AND previsto_em >= ? AND previsto_em <= ? THEN valor ELSE 0 END), 0) as due_30_days_amount,
                SUM(CASE WHEN status = ? AND previsto_em >= ? AND previsto_em <= ? THEN 1 ELSE 0 END) as due_30_days_count,
                COALESCE(SUM(CASE WHEN status = ? THEN valor ELSE 0 END), 0) as received_amount,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as received_count,
                SUM(CASE WHEN status = ? AND modo_conciliacao = ? THEN 1 ELSE 0 END) as manual_pending_count',
                [
                    CardReceiptStatus::Expected->value,
                    CardReceiptStatus::Expected->value,
                    CardReceiptStatus::Expected->value, today()->toDateString(),
                    CardReceiptStatus::Expected->value, today()->toDateString(),
                    CardReceiptStatus::Expected->value, today()->toDateString(), today()->addDays(30)->toDateString(),
                    CardReceiptStatus::Expected->value, today()->toDateString(), today()->addDays(30)->toDateString(),
                    CardReceiptStatus::Received->value,
                    CardReceiptStatus::Received->value,
                    CardReceiptStatus::Expected->value, CardReconciliationMode::Manual->value,
                ],
            )
            ->toBase()
            ->first();

        return [
            'expected_amount' => (int) ($row->expected_amount ?? 0),
            'expected_count' => (int) ($row->expected_count ?? 0),
            'overdue_amount' => (int) ($row->overdue_amount ?? 0),
            'overdue_count' => (int) ($row->overdue_count ?? 0),
            'due_30_days_amount' => (int) ($row->due_30_days_amount ?? 0),
            'due_30_days_count' => (int) ($row->due_30_days_count ?? 0),
            'received_amount' => (int) ($row->received_amount ?? 0),
            'received_count' => (int) ($row->received_count ?? 0),
            'manual_pending_count' => (int) ($row->manual_pending_count ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, array{expected: int, received: int}>
     */
    public function forecast(array $filters): array
    {
        $rows = $this->receiptsQuery($filters)
            ->whereIn('status', [CardReceiptStatus::Expected->value, CardReceiptStatus::Received->value])
            ->selectRaw('previsto_em as forecast_date, status, COALESCE(SUM(valor), 0) as amount')
            ->groupBy('previsto_em', 'status')
            ->orderBy('previsto_em')
            ->limit(180)
            ->toBase()
            ->get();

        $forecast = [];

        foreach ($rows as $row) {
            $date = Carbon::parse((string) $row->forecast_date)->format('d/m/Y');
            $forecast[$date] ??= ['expected' => 0, 'received' => 0];
            $key = $row->status === CardReceiptStatus::Received->value ? 'received' : 'expected';
            $forecast[$date][$key] += (int) $row->amount;
        }

        return $forecast;
    }

    /** @param array<string, mixed> $filters
     * @return Builder<RecebimentoCartao>
     */
    public function queryForFilters(array $filters): Builder
    {
        return $this->receiptsQuery($filters)
            ->with(['lancamento:id,nome,quantidade_parcelas_cartao'])
            ->orderBy('previsto_em')
            ->orderBy('numero_repasse');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    private function cashRows(array $filters, bool $groupedByDate): Collection
    {
        $direct = $this->launchQuery($filters, applyDateFilter: true)
            ->where('lancamentos.status', StatusLacamento::Pago->value)
            ->whereIn('lancamentos.forma_pagamento', [FormaPagamento::Pix, FormaPagamento::Dinheiro, FormaPagamento::Cartao])
            ->where(function (Builder $query): void {
                $query->where('lancamentos.tipo', TipoLacamento::Despesa->value)
                    ->orWhere('lancamentos.forma_pagamento', '!=', FormaPagamento::Cartao->value);
            })
            ->select('lancamentos.tipo')
            ->selectRaw(($groupedByDate ? 'DATE(lancamentos.data) as flow_date, ' : '').'COUNT(*) as entries, COALESCE(SUM(ABS(lancamentos.valor)), 0) as amount')
            ->groupBy('lancamentos.tipo')
            ->when($groupedByDate, fn (Builder $query): Builder => $query->groupByRaw('DATE(lancamentos.data)'))
            ->toBase()
            ->get();

        if (! $this->cardPaymentMethodIsIncluded($filters)) {
            return $direct;
        }

        $cards = RecebimentoCartao::query()
            ->join('lancamentos', 'lancamentos.id', '=', 'recebimentos_cartao.lancamento_id')
            ->where('recebimentos_cartao.status', CardReceiptStatus::Received->value)
            ->whereNotNull('recebimentos_cartao.recebido_em')
            ->whereIn('lancamentos.id', $this->launchQuery($filters, applyDateFilter: false)->select('id'))
            ->when(FinancialDashboardFilters::startDate($filters), fn (Builder $query, $date): Builder => $query->where('recebimentos_cartao.recebido_em', '>=', $date))
            ->when(FinancialDashboardFilters::endDate($filters), fn (Builder $query, $date): Builder => $query->where('recebimentos_cartao.recebido_em', '<=', $date))
            ->when(
                FinancialDashboardFilters::cardReconciliationModeValues($filters) !== [],
                fn (Builder $query): Builder => $query->whereIn('recebimentos_cartao.modo_conciliacao', FinancialDashboardFilters::cardReconciliationModeValues($filters)),
            )
            ->select('lancamentos.tipo')
            ->selectRaw(($groupedByDate ? 'DATE(recebimentos_cartao.recebido_em) as flow_date, ' : '').'COUNT(*) as entries, COALESCE(SUM(recebimentos_cartao.valor), 0) as amount')
            ->groupBy('lancamentos.tipo')
            ->when($groupedByDate, fn (Builder $query): Builder => $query->groupByRaw('DATE(recebimentos_cartao.recebido_em)'))
            ->toBase()
            ->get();

        return $direct->concat($cards);
    }

    /** @param array<string, mixed> $filters
     * @return Builder<RecebimentoCartao>
     */
    private function receiptsQuery(array $filters): Builder
    {
        $statuses = FinancialDashboardFilters::cardReceiptStatusValues($filters);
        $modes = FinancialDashboardFilters::cardReconciliationModeValues($filters);

        return RecebimentoCartao::query()
            ->when(FinancialDashboardFilters::startDate($filters), fn (Builder $query, $date): Builder => $query->whereDate('previsto_em', '>=', $date))
            ->when(FinancialDashboardFilters::endDate($filters), fn (Builder $query, $date): Builder => $query->whereDate('previsto_em', '<=', $date))
            ->when($statuses !== [], fn (Builder $query): Builder => $query->whereIn('status', $statuses))
            ->when($modes !== [], fn (Builder $query): Builder => $query->whereIn('modo_conciliacao', $modes))
            ->whereHas('lancamento', fn (Builder $query): Builder => $this->applyLaunchFilters($query, $filters, applyDateFilter: false));
    }

    /** @param array<string, mixed> $filters
     * @return Builder<Lancamento>
     */
    private function launchQuery(array $filters, bool $applyDateFilter): Builder
    {
        return $this->applyLaunchFilters(Lancamento::query(), $filters, $applyDateFilter);
    }

    /** @param Builder<Lancamento> $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Lancamento>
     */
    private function applyLaunchFilters(Builder $query, array $filters, bool $applyDateFilter): Builder
    {
        $categoryIds = FinancialDashboardFilters::categoryIds($filters);

        return $query
            ->when($applyDateFilter && FinancialDashboardFilters::startDate($filters), fn (Builder $query, $date): Builder => $query->where('lancamentos.data', '>=', $date))
            ->when($applyDateFilter && FinancialDashboardFilters::endDate($filters), fn (Builder $query, $date): Builder => $query->where('lancamentos.data', '<=', $date))
            ->when(FinancialDashboardFilters::statusValues($filters) !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.status', FinancialDashboardFilters::statusValues($filters)))
            ->when(FinancialDashboardFilters::typeValues($filters) !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.tipo', FinancialDashboardFilters::typeValues($filters)))
            ->when(FinancialDashboardFilters::paymentMethodValues($filters) !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.forma_pagamento', FinancialDashboardFilters::paymentMethodValues($filters)))
            ->when($categoryIds !== [], fn (Builder $query): Builder => $query->withCategories($categoryIds));
    }

    /** @param array<string, mixed> $filters */
    private function cardPaymentMethodIsIncluded(array $filters): bool
    {
        $paymentMethods = FinancialDashboardFilters::paymentMethodValues($filters);

        return $paymentMethods === [] || in_array(FormaPagamento::Cartao->value, $paymentMethods, true);
    }

    /** @param Collection<int, object> $rows
     * @return array<int, int>
     */
    private function cashTotalsByType(Collection $rows): array
    {
        return $rows
            ->groupBy(fn (object $row): int => (int) $row->tipo)
            ->map(fn (Collection $rows): int => $rows->sum(fn (object $row): int => (int) $row->amount))
            ->all();
    }
}
