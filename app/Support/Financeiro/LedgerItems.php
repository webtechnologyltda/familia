<?php

namespace App\Support\Financeiro;

use App\Enums\CardReceiptStatus;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LedgerItems
{
    private const EDITABLE_METADATA = ['nome', 'descricao', 'comprador', 'comprovante'];

    /** Caller owns the transaction covering the entry, its items and card schedule. */
    public static function save(Lancamento $entry, array $data, int $userId): Lancamento
    {
        $entry->exists ? Gate::authorize('update', $entry) : Gate::authorize('create', Lancamento::class);

        if ($entry->registration_id !== null) {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
        }

        if ($entry->exists) {
            $entry = Lancamento::lockForUpdate()->findOrFail($entry->id);
        } else {
            $entry->user_id = $userId;
        }

        if ($entry->exists && ($entry->isPaymentFragment() || $entry->hasPartialPayments())) {
            $entry->update(Arr::only($data, self::EDITABLE_METADATA));

            return $entry;
        }

        if ($entry->isLinkedCharge()) {
            return self::saveLinkedCharge($entry, $data);
        }

        $items = self::normalize($data['items'] ?? []);
        unset($data['items']);
        if ($items->isNotEmpty()) {
            $data['valor'] = $items->sum('valor');
            if ($data['valor'] > 2147483647) {
                throw ValidationException::withMessages(['data.items' => 'O total dos itens excede o limite de um lançamento.']);
            }
            $data['categoria_lancamento_id'] = null;
        }
        $entry->fill($data);
        if ($entry->status === StatusLacamento::Parcial) {
            throw ValidationException::withMessages(['data.status' => 'Registre um pagamento para definir a situação de um lançamento parcial.']);
        }
        $entry->valor = ($entry->tipo === TipoLacamento::Despesa ? -1 : 1) * abs($data['valor']);

        if ($entry->exists && $entry->isDirty(['valor', 'tipo', 'data', 'forma_pagamento', 'quantidade_parcelas_cartao', 'status'])
            && $entry->recebimentosCartao()->where('status', CardReceiptStatus::Received)->exists()) {
            throw ValidationException::withMessages(['data.valor' => 'Este lançamento já possui repasse recebido. Confira a conciliação antes de alterar a venda.']);
        }

        $entry->save();
        $entry->items()->delete();
        $entry->items()->createMany($items);

        return $entry;
    }

    public static function normalize(array $items): Collection
    {
        $items = collect($items);
        $registrationCategory = $items->contains(fn (array $item): bool => filled($item['campista_id'] ?? null))
            ? CategoriaLancamento::registrationCategoryId()
            : null;
        $items = $items->map(fn (array $item) => [
            'nome' => $item['nome'],
            'categoria_lancamento_id' => $item['categoria_lancamento_id'] ?? null,
            'campista_id' => $registrationCategory !== null
                && (string) ($item['categoria_lancamento_id'] ?? '') === (string) $registrationCategory
                && filled($item['campista_id'] ?? null)
                ? $item['campista_id']
                : null,
            'valor' => $item['valor'],
        ]);
        Validator::make(['data' => ['items' => $items->all()]], [
            'data.items.*.campista_id' => ['nullable', 'integer', 'exists:campistas,id'],
        ])->validate();

        return $items;
    }

    private static function saveLinkedCharge(Lancamento $entry, array $data): Lancamento
    {
        if ($entry->registration_id && $entry->status === StatusLacamento::Pendente && ! $entry->estorno_de
            && array_key_exists('items', $data)) {
            $items = self::normalize($data['items']);
            if ($items->isNotEmpty() && $items->sum('valor') !== $entry->outstandingAmount()) {
                throw ValidationException::withMessages(['data.items' => 'O total dos itens deve corresponder ao saldo do lançamento.']);
            }

            $entry->items()->delete();
            $entry->items()->createMany($items);
        }

        $entry->update(Arr::only($data, self::EDITABLE_METADATA));

        return $entry;
    }
}
