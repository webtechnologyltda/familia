<?php

namespace App\Support\Dashboard;

use App\Enums\FormaPagamento;
use App\Models\Lancamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinancialDashboardData
{
    public function queryForFilters(array $filters): Builder
    {
        $startDate = FinancialDashboardFilters::startDate($filters);
        $endDate = FinancialDashboardFilters::endDate($filters);
        $statuses = FinancialDashboardFilters::statusValues($filters);
        $types = FinancialDashboardFilters::typeValues($filters);
        $paymentMethods = FinancialDashboardFilters::paymentMethodValues($filters);

        $categories = FinancialDashboardFilters::categoryIds($filters);

        return Lancamento::query()->with(['categoria', 'items.categoria'])
            ->when($categories !== [], fn (Builder $query): Builder => $query->withCategories($categories))
            ->when($startDate !== null, fn (Builder $query): Builder => $query->where('lancamentos.data', '>=', $startDate))
            ->when($endDate !== null, fn (Builder $query): Builder => $query->where('lancamentos.data', '<=', $endDate))
            ->when($statuses !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.status', $statuses))
            ->when($types !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.tipo', $types))
            ->when($paymentMethods !== [], fn (Builder $query): Builder => $query->whereIn('lancamentos.forma_pagamento', $paymentMethods));
    }

    /** @return array<string, int> */
    public function categoryTotals(array $filters, int $limit = 10): array
    {
        return $this->itemAmounts($filters)
            ->leftJoin('categorias_lancamento as dashboard_categories', function ($join) {
                $join->on('dashboard_categories.id', '=', DB::raw('COALESCE(lancamento_items.categoria_lancamento_id, lancamentos.categoria_lancamento_id)'));
            })
            ->selectRaw("COALESCE(dashboard_categories.nome, 'Sem categoria') as category_name")
            ->selectRaw('COALESCE(SUM(ABS(COALESCE(lancamento_items.valor, lancamentos.valor))), 0) as amount')
            ->groupByRaw("COALESCE(dashboard_categories.nome, 'Sem categoria')")
            ->orderByDesc('amount')
            ->limit($limit)
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->category_name => (int) $row->amount])
            ->all();
    }

    /** @return array<string, int> */
    public function paymentMethodTotals(array $filters): array
    {
        $query = $this->itemAmounts($filters);

        $rows = $query
            ->select('lancamentos.forma_pagamento')
            ->selectRaw('COALESCE(SUM(ABS(COALESCE(lancamento_items.valor, lancamentos.valor))), 0) as amount')
            ->groupBy('lancamentos.forma_pagamento')
            ->orderBy('lancamentos.forma_pagamento')
            ->toBase()
            ->get();

        return $rows
            ->mapWithKeys(function (object $row): array {
                $paymentMethodValue = (int) $row->forma_pagamento;
                $paymentMethod = FormaPagamento::tryFrom($paymentMethodValue);

                return [
                    $paymentMethod?->getLabel() ?? 'Não informada' => (int) $row->amount,
                ];
            })
            ->all();
    }

    private function itemAmounts(array $filters): Builder
    {
        $categories = FinancialDashboardFilters::categoryIds($filters);

        return $this->queryForFilters([...$filters, 'categoria_lancamento_id' => []])
            ->leftJoin('lancamento_items', 'lancamento_items.lancamento_id', '=', 'lancamentos.id')
            ->when($categories, fn (Builder $query) => $query->whereIn(
                DB::raw('COALESCE(lancamento_items.categoria_lancamento_id, lancamentos.categoria_lancamento_id)'),
                $categories,
            ));
    }
}
