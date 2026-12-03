<?php

namespace App\Support\Financeiro\Cartao;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CardReceiptSynchronizer
{
    public function __construct(private readonly CardReceiptScheduleCalculator $schedule) {}

    /** @param array<string, mixed> $data */
    public function applyConfigurationDefaults(array $data): array
    {
        if (! $this->requiresSchedule($data)) {
            return $this->clearCardFields($data);
        }

        $settings = app(GeneralSettings::class);
        $installments = (int) ($data['quantidade_parcelas_cartao'] ?? 1);
        $maximum = max(1, min(36, $settings->cartao_maximo_parcelas));

        if ($installments < 1 || $installments > $maximum) {
            throw ValidationException::withMessages([
                'data.quantidade_parcelas_cartao' => "Informe entre 1 e {$maximum} parcelas.",
            ]);
        }

        return [
            ...$data,
            'quantidade_parcelas_cartao' => $installments,
            'regra_recebimento_cartao' => $data['regra_recebimento_cartao'] ?? $settings->cartao_regra_recebimento->value,
            'contagem_dias_cartao' => $data['contagem_dias_cartao'] ?? $settings->cartao_contagem_dias->value,
            'primeiro_repasse_dias_cartao' => (int) ($data['primeiro_repasse_dias_cartao'] ?? $settings->cartao_primeiro_repasse_dias),
            'intervalo_repasses_dias_cartao' => (int) ($data['intervalo_repasses_dias_cartao'] ?? $settings->cartao_intervalo_repasses_dias),
            'modo_conciliacao_cartao' => $data['modo_conciliacao_cartao'] ?? $settings->cartao_modo_conciliacao->value,
            'cartao_revisao_pendente' => false,
        ];
    }

    public function sync(Lancamento $lancamento): void
    {
        DB::transaction(function () use ($lancamento): void {
            $lancamento->refresh();

            if (! $this->requiresSchedule($lancamento->getAttributes())) {
                $lancamento->recebimentosCartao()->where('status', '!=', CardReceiptStatus::Received->value)->update(['status' => CardReceiptStatus::Cancelled->value]);

                return;
            }

            if ($lancamento->recebimentosCartao()->where('status', CardReceiptStatus::Received->value)->exists()) {
                return;
            }

            $reconciliation = CardReconciliationMode::from((string) $lancamento->modo_conciliacao_cartao);
            $rows = $this->schedule->calculate(
                totalInCents: abs((int) $lancamento->valor),
                installmentCount: (int) $lancamento->quantidade_parcelas_cartao,
                saleDate: CarbonImmutable::parse($lancamento->data),
                rule: CardReceiptRule::from((string) $lancamento->regra_recebimento_cartao),
                dayCountingMode: CardDayCountingMode::from((string) $lancamento->contagem_dias_cartao),
                firstReceiptDays: (int) $lancamento->primeiro_repasse_dias_cartao,
                receiptIntervalDays: (int) $lancamento->intervalo_repasses_dias_cartao,
            );

            $lancamento->recebimentosCartao()->delete();

            foreach ($rows as $row) {
                $receivedNow = $lancamento->status === StatusLacamento::Pago
                    && $reconciliation === CardReconciliationMode::Automatic
                    && $row['expected_at']->lessThanOrEqualTo(today());
                $status = match (true) {
                    $lancamento->status === StatusLacamento::Cancelado => CardReceiptStatus::Cancelled,
                    $lancamento->status !== StatusLacamento::Pago => CardReceiptStatus::AwaitingPayment,
                    $receivedNow => CardReceiptStatus::Received,
                    default => CardReceiptStatus::Expected,
                };

                $lancamento->recebimentosCartao()->create([
                    'numero_repasse' => $row['number'],
                    'total_repasses' => $row['total'],
                    'valor' => $row['amount'],
                    'previsto_em' => $row['expected_at'],
                    'recebido_em' => $receivedNow ? now() : null,
                    'status' => $status,
                    'modo_conciliacao' => $reconciliation,
                ]);
            }
        }, attempts: 3);
    }

    /** @param array<string, mixed> $data */
    private function requiresSchedule(array $data): bool
    {
        $payment = $data['forma_pagamento'] ?? null;
        $type = $data['tipo'] ?? null;

        return (int) ($payment instanceof FormaPagamento ? $payment->value : $payment) === FormaPagamento::Cartao->value
            && in_array((int) ($type instanceof TipoLacamento ? $type->value : $type), [TipoLacamento::Receita->value, TipoLacamento::Doacao->value], true);
    }

    /** @param array<string, mixed> $data */
    private function clearCardFields(array $data): array
    {
        foreach (['quantidade_parcelas_cartao', 'regra_recebimento_cartao', 'contagem_dias_cartao', 'primeiro_repasse_dias_cartao', 'intervalo_repasses_dias_cartao', 'modo_conciliacao_cartao'] as $field) {
            $data[$field] = null;
        }

        return $data;
    }
}
