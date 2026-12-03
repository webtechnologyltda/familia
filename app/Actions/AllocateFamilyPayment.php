<?php

namespace App\Actions;

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Models\Campista;
use App\Models\Lancamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AllocateFamilyPayment
{
    /** @param array<int,int> $amounts Amounts in cents keyed by charge ID. */
    public static function execute(array $amounts, FormaPagamento $method, int $installments = 1): void
    {
        DB::transaction(function () use ($amounts, $method, $installments) {
            if (! $amounts || $method === FormaPagamento::NaoPago) {
                throw ValidationException::withMessages(['items' => 'Selecione as cobranças e a forma de pagamento.']);
            }
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $batch = (string) Str::uuid();
            ksort($amounts);
            foreach ($amounts as $chargeId => $value) {
                $charge = Lancamento::cobrancasDeInscricoesHabilitadas()->lockForUpdate()->findOrFail($chargeId);
                if ($charge->status !== StatusLacamento::Pendente || $value <= 0 || $value > $charge->valor) {
                    throw ValidationException::withMessages(['items' => 'O valor deve estar entre um centavo e o saldo pendente de cada inscrição.']);
                }
                $receipt = $charge;
                if ($value < $charge->valor) {
                    $receipt = $charge->replicate(['registration_id', 'registration_type', 'submission_key']);
                    $receipt->cobranca_de = $charge->id;
                    $receipt->valor = $value;
                    $charge->valor -= $value;
                    $charge->save();
                } elseif ($charge->registration_type === Campista::class) {
                    Campista::findOrFail($charge->registration_id)->update(['status' => StatusInscricao::Pago, 'dia_pagamento' => now(), 'forma_pagamento' => $method]);
                }
                $receipt->lote_pagamento = $batch;
                $receipt->status = StatusLacamento::Pago;
                $receipt->forma_pagamento = $method;
                if ($method === FormaPagamento::Cartao) {
                    $receipt->quantidade_parcelas_cartao = $installments;
                }
                $receipt->data = now();
                $receipt->save();
            }
        });
    }
}
