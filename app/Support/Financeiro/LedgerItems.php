<?php

namespace App\Support\Financeiro;

use App\Enums\CardReceiptStatus;
use App\Enums\TipoLacamento;
use App\Models\Lancamento;
use Illuminate\Validation\ValidationException;

class LedgerItems
{
    /** Caller owns the transaction covering the entry, its items and card schedule. */
    public static function save(Lancamento $entry, array $data, int $userId): Lancamento
    {
        if ($entry->exists) {
            $entry = Lancamento::lockForUpdate()->findOrFail($entry->id);
        } else {
            $entry->user_id = $userId;
        }

        $items = collect($data['items'] ?? [])->map(fn (array $item) => [
            'nome' => $item['nome'],
            'categoria_lancamento_id' => $item['categoria_lancamento_id'] ?? null,
            'valor' => $item['valor'],
        ]);
        unset($data['items']);
        if ($items->isNotEmpty()) {
            $data['valor'] = $items->sum('valor');
            if ($data['valor'] > 2147483647) {
                throw ValidationException::withMessages(['data.items' => 'O total dos itens excede o limite de um lançamento.']);
            }
            $data['categoria_lancamento_id'] = null;
        }
        $entry->fill($data);
        $entry->valor = ($entry->tipo === TipoLacamento::Despesa ? -1 : 1) * abs($data['valor']);

        if ($entry->isLinkedCharge() && ($items->isNotEmpty() || $entry->isDirty(['valor', 'tipo', 'status', 'forma_pagamento']))) {
            throw ValidationException::withMessages(['data.valor' => 'Use a inscrição para ajustar a cobrança, receber ou cancelar o pagamento.']);
        }
        if ($entry->exists && $entry->isDirty(['valor', 'tipo', 'data', 'forma_pagamento', 'quantidade_parcelas_cartao', 'status'])
            && $entry->recebimentosCartao()->where('status', CardReceiptStatus::Received)->exists()) {
            throw ValidationException::withMessages(['data.valor' => 'Este lançamento já possui repasse recebido. Confira a conciliação antes de alterar a venda.']);
        }

        $entry->save();
        $entry->items()->delete();
        $entry->items()->createMany($items);

        return $entry;
    }
}
