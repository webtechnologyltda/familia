<?php

namespace App\Support\Financeiro;

use App\Enums\CardReceiptStatus;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;

class CashFlowQuery
{
    /**
     * @return array{
     *     revenue: int,
     *     donations: int,
     *     expenses: int,
     *     balance: int,
     *     expected_receivable: int,
     *     expected_payable: int,
     *     card_receivable: int,
     *     card_overdue: int,
     *     payment_methods: array<int, array{revenue: int, donations: int, expenses: int, balance: int}>
     * }
     */
    public function totals(): array
    {
        $receivedCards = fn (TipoLacamento $type) => RecebimentoCartao::query()
            ->where('recebimentos_cartao.status', CardReceiptStatus::Received->value)
            ->join('lancamentos', 'lancamentos.id', '=', 'recebimentos_cartao.lancamento_id')
            ->where('lancamentos.tipo', $type->value)
            ->selectRaw('COALESCE(SUM(recebimentos_cartao.valor), 0)');

        $receivableCards = RecebimentoCartao::query()
            ->where('status', CardReceiptStatus::Expected->value)
            ->selectRaw('COALESCE(SUM(valor), 0)');
        $overdueCards = (clone $receivableCards)->whereDate('previsto_em', '<', today());

        $row = Lancamento::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento IN (?, ?) AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as direct_revenue,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento IN (?, ?) AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as direct_donations,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento IN (?, ?, ?) AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as expenses,
                COALESCE(SUM(CASE WHEN tipo IN (?, ?) AND forma_pagamento <> ? AND status = ? THEN ABS(valor) ELSE 0 END), 0) as direct_expected_receivable,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento <> ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as direct_expected_payable,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as pix_revenue,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as cash_revenue,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as pix_donations,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as cash_donations,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as pix_expenses,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as cash_expenses,
                COALESCE(SUM(CASE WHEN status = ? AND forma_pagamento = ? AND tipo = ? THEN ABS(valor) ELSE 0 END), 0) as card_expenses',
                [
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, FormaPagamento::Dinheiro->value, TipoLacamento::Receita->value,
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, FormaPagamento::Dinheiro->value, TipoLacamento::Doacao->value,
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, FormaPagamento::Dinheiro->value, FormaPagamento::Cartao->value, TipoLacamento::Despesa->value,
                    TipoLacamento::Receita->value, TipoLacamento::Doacao->value, FormaPagamento::NaoPago->value, StatusLacamento::Pendente->value,
                    StatusLacamento::Pendente->value, FormaPagamento::NaoPago->value, TipoLacamento::Despesa->value,
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, TipoLacamento::Receita->value,
                    StatusLacamento::Pago->value, FormaPagamento::Dinheiro->value, TipoLacamento::Receita->value,
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, TipoLacamento::Doacao->value,
                    StatusLacamento::Pago->value, FormaPagamento::Dinheiro->value, TipoLacamento::Doacao->value,
                    StatusLacamento::Pago->value, FormaPagamento::Pix->value, TipoLacamento::Despesa->value,
                    StatusLacamento::Pago->value, FormaPagamento::Dinheiro->value, TipoLacamento::Despesa->value,
                    StatusLacamento::Pago->value, FormaPagamento::Cartao->value, TipoLacamento::Despesa->value,
                ],
            )
            ->selectSub($receivedCards(TipoLacamento::Receita), 'card_revenue')
            ->selectSub($receivedCards(TipoLacamento::Doacao), 'card_donations')
            ->selectSub($receivableCards, 'card_receivable')
            ->selectSub($overdueCards, 'card_overdue')
            ->toBase()
            ->first();

        $revenue = (int) ($row->direct_revenue ?? 0) + (int) ($row->card_revenue ?? 0);
        $donations = (int) ($row->direct_donations ?? 0) + (int) ($row->card_donations ?? 0);
        $expenses = (int) ($row->expenses ?? 0);

        $paymentMethods = [
            FormaPagamento::Pix->value => [
                'revenue' => (int) ($row->pix_revenue ?? 0),
                'donations' => (int) ($row->pix_donations ?? 0),
                'expenses' => (int) ($row->pix_expenses ?? 0),
            ],
            FormaPagamento::Dinheiro->value => [
                'revenue' => (int) ($row->cash_revenue ?? 0),
                'donations' => (int) ($row->cash_donations ?? 0),
                'expenses' => (int) ($row->cash_expenses ?? 0),
            ],
            FormaPagamento::Cartao->value => [
                'revenue' => (int) ($row->card_revenue ?? 0),
                'donations' => (int) ($row->card_donations ?? 0),
                'expenses' => (int) ($row->card_expenses ?? 0),
            ],
        ];

        foreach ($paymentMethods as $paymentMethod => $totals) {
            $paymentMethods[$paymentMethod]['balance'] = $totals['revenue'] + $totals['donations'] - $totals['expenses'];
        }

        return [
            'revenue' => $revenue,
            'donations' => $donations,
            'expenses' => $expenses,
            'balance' => $revenue + $donations - $expenses,
            'expected_receivable' => (int) ($row->direct_expected_receivable ?? 0) + (int) ($row->card_receivable ?? 0),
            'expected_payable' => (int) ($row->direct_expected_payable ?? 0),
            'card_receivable' => (int) ($row->card_receivable ?? 0),
            'card_overdue' => (int) ($row->card_overdue ?? 0),
            'payment_methods' => $paymentMethods,
        ];
    }
}
