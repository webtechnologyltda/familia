<?php

namespace App\Filament\Resources\LancamentoResource\Widgets;

use App\Enums\FormaPagamento;
use App\Filament\Resources\LancamentoResource;
use App\Support\Financeiro\CashFlowQuery;
use Filament\Widgets\Concerns\CanPoll;
use Filament\Widgets\Widget;

class StatsFinanceiro extends Widget
{
    use CanPoll;

    public static function canView(): bool
    {
        return LancamentoResource::canViewAny();
    }

    protected static ?string $label = 'Resumo de lançamentos';

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.resources.lancamento-resource.widgets.stats-financeiro';

    /**
     * @return array{main: list<array{label: string, description: string, value: string, value_color: string, icon: string, color: string, payment_methods: list<array{label: string, value: string, icon: string, color: string}>}>, card_receivables: list<array{label: string, value: string, icon: string, color: string}>}
     */
    protected function summary(): array
    {
        $totals = app(CashFlowQuery::class)->totals();

        return [
            'main' => [
                $this->mainCard('Receitas em caixa', 'Valores efetivamente recebidos', $totals['revenue'], 'revenue', 'heroicon-m-arrow-trending-up', 'success', $totals),
                $this->mainCard('Despesas', 'Saídas já pagas', $totals['expenses'], 'expenses', 'heroicon-m-arrow-trending-down', 'danger', $totals, valueColor: 'danger'),
                $this->mainCard('Doações', 'Entradas classificadas como doação', $totals['donations'], 'donations', 'heroicon-m-gift', 'info', $totals, valueColor: 'blue'),
                $this->mainCard(
                    'Total em caixa',
                    'Saldo realizado disponível',
                    $totals['balance'],
                    'balance',
                    'heroicon-m-banknotes',
                    $totals['balance'] >= 0 ? 'warning' : 'danger',
                    $totals,
                    valueColor: match (true) {
                        $totals['balance'] < 0 => 'danger',
                        $totals['balance'] > 0 => 'success',
                        default => 'neutral',
                    },
                ),
            ],
            'card_receivables' => [
                [
                    'label' => 'A receber',
                    'value' => $this->money($totals['expected_receivable']),
                    'icon' => 'heroicon-m-arrow-up-circle',
                    'color' => 'info',
                ],
                [
                    'label' => 'A pagar',
                    'value' => $this->money($totals['expected_payable']),
                    'icon' => 'heroicon-m-arrow-down-circle',
                    'color' => 'danger',
                ],
                [
                    'label' => 'Cartão a receber',
                    'value' => $this->money($totals['card_receivable']),
                    'icon' => 'heroicon-m-credit-card',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Cartão vencido para conciliar',
                    'value' => $this->money($totals['card_overdue']),
                    'icon' => 'heroicon-m-exclamation-triangle',
                    'color' => 'danger',
                ],
            ],
        ];
    }

    /**
     * @param  array{payment_methods: array<int, array{revenue: int, donations: int, expenses: int, balance: int}>}  $totals
     * @return array{label: string, description: string, value: string, value_color: string, icon: string, color: string, payment_methods: list<array{label: string, value: string, icon: string, color: string}>}
     */
    private function mainCard(string $label, string $description, int $amount, string $metric, string $icon, string $color, array $totals, string $valueColor = 'neutral'): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'value' => $this->money($amount),
            'value_color' => $valueColor,
            'icon' => $icon,
            'color' => $color,
            'payment_methods' => array_map(
                fn (FormaPagamento $paymentMethod): array => [
                    'label' => $paymentMethod->getLabel(),
                    'value' => $this->money($totals['payment_methods'][$paymentMethod->value][$metric]),
                    'icon' => $paymentMethod->getIcon(),
                    'color' => $paymentMethod->getColor(),
                ],
                [FormaPagamento::Pix, FormaPagamento::Dinheiro, FormaPagamento::Cartao],
            ),
        ];
    }

    /**
     * @return array{summary: array{main: list<array{label: string, description: string, value: string, value_color: string, icon: string, color: string, payment_methods: list<array{label: string, value: string, icon: string}>}>, card_receivables: list<array{label: string, value: string, icon: string, color: string}>}}
     */
    #[\Override]
    protected function getViewData(): array
    {
        return ['summary' => $this->summary()];
    }

    protected function getPollingInterval(): ?string
    {
        return '60s';
    }

    private function money(int $amount): string
    {
        return ($amount < 0 ? '-R$ ' : 'R$ ').number_format(abs($amount) / 100, 2, ',', '.');
    }
}
