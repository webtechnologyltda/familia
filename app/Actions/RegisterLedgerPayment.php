<?php

namespace App\Actions;

use App\Enums\CardReceiptStatus;
use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterLedgerPayment
{
    /** The amount is expressed in positive cents for both incoming and outgoing payments. */
    public static function execute(
        Lancamento $entry,
        int $amount,
        FormaPagamento $method,
        int $installments = 1,
        ?string $date = null,
        ?string $batch = null,
    ): Lancamento {
        return DB::transaction(function () use ($entry, $amount, $method, $installments, $date, $batch): Lancamento {
            if ($entry->registration_id !== null) {
                DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            }

            $entry = Lancamento::lockForUpdate()->findOrFail($entry->id);
            Gate::authorize('registerPayment', $entry);

            if ($entry->registration_id !== null) {
                abort_unless($entry->registration_type === (new Campista)->getMorphClass() || app(GeneralSettings::class)->equipe_trabalho_habilitada, 403);
            }

            $balance = $entry->outstandingAmount();
            if ($entry->isPaymentFragment() || $entry->estorno_de !== null || $amount < 1 || $amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'Informe um valor entre um centavo e o saldo pendente do lançamento.']);
            }
            if ($method === FormaPagamento::NaoPago) {
                throw ValidationException::withMessages(['method' => 'Selecione uma forma de pagamento.']);
            }
            if ($method === FormaPagamento::Cartao) {
                $maxInstallments = max(1, min(36, app(GeneralSettings::class)->cartao_maximo_parcelas));
                if ($installments < 1 || $installments > $maxInstallments) {
                    throw ValidationException::withMessages(['installments' => "Informe entre 1 e {$maxInstallments} parcelas."]);
                }
            }
            if ($entry->recebimentosCartao()->where('status', CardReceiptStatus::Received)->exists()) {
                throw ValidationException::withMessages(['amount' => 'Confira a conciliação antes de alterar um lançamento com repasses já recebidos.']);
            }

            $receipt = $entry;
            if ($amount < $balance) {
                $receipt = $entry->replicate(['registration_id', 'registration_type', 'estorno_de']);
                $receipt->cobranca_de = $entry->id;
                $receipt->valor = $entry->valor < 0 ? -$amount : $amount;
                $entry->valor -= $receipt->valor;
                $entry->save();
            }

            $receipt->lote_pagamento = $batch ?? $receipt->lote_pagamento;
            $receipt->status = StatusLacamento::Pago;
            $receipt->forma_pagamento = $method;
            $receipt->quantidade_parcelas_cartao = $method === FormaPagamento::Cartao ? $installments : null;
            $receipt->cartao_revisao_pendente = false;
            $receipt->data = $date ?? now()->toDateString();
            $receipt->save();

            if ($receipt !== $entry) {
                self::allocateItems($entry, $receipt, $amount, $balance);
            } elseif ($entry->registration_type === (new Campista)->getMorphClass()) {
                Campista::findOrFail($entry->registration_id)->update([
                    'status' => StatusInscricao::Pago,
                    'dia_pagamento' => $receipt->data,
                    'forma_pagamento' => $method,
                ]);
            }

            return $receipt;
        }, attempts: 3);
    }

    private static function allocateItems(Lancamento $entry, Lancamento $receipt, int $amount, int $balance): void
    {
        $items = $entry->items()->get();
        if ($items->isNotEmpty() && $items->sum('valor') !== $balance) {
            throw ValidationException::withMessages(['amount' => 'O total dos itens deve corresponder ao saldo do lançamento.']);
        }

        $runningBalance = 0;
        $allocated = 0;
        foreach ($items as $item) {
            $runningBalance += $item->valor;
            // Allocate by cumulative share so every cent belongs to exactly one item.
            $runningAllocation = intdiv($amount * $runningBalance, $balance);
            $allocatedToItem = $runningAllocation - $allocated;
            $allocated = $runningAllocation;

            if ($allocatedToItem === 0) {
                continue;
            }

            $receipt->items()->create([
                'nome' => $item->nome,
                'categoria_lancamento_id' => $item->categoria_lancamento_id,
                'campista_id' => $item->campista_id,
                'valor' => $allocatedToItem,
            ]);

            $item->valor_original ??= $item->valor;
            $item->valor -= $allocatedToItem;
            $item->save();
        }
    }
}
