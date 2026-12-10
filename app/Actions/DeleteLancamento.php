<?php

namespace App\Actions;

use App\Enums\StatusLacamento;
use App\Models\Lancamento;
use Illuminate\Support\Facades\DB;

final class DeleteLancamento
{
    public static function execute(Lancamento $entry): void
    {
        DB::transaction(function () use ($entry): void {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();

            $origin = $entry->paymentOrigin()->lockForUpdate()->first();
            $entry = Lancamento::lockForUpdate()->findOrFail($entry->getKey());

            if ($origin && $origin->status !== StatusLacamento::Pago && $entry->status === StatusLacamento::Pago) {
                self::restoreOutstandingAmount($origin, $entry);
            }

            self::deleteWithDependents($entry);
        }, attempts: 3);
    }

    /** The caller holds a lock on the entry and owns the transaction. */
    public static function deleteWithDependents(Lancamento $entry): void
    {
        $entries = collect([$entry->getKey() => $entry]);
        $pending = [$entry->getKey()];

        while ($pending !== []) {
            $dependents = Lancamento::query()
                ->where(fn ($query) => $query->whereIn('cobranca_de', $pending)->orWhereIn('estorno_de', $pending))
                ->whereKeyNot($entries->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $pending = $dependents->modelKeys();
            foreach ($dependents as $dependent) {
                $entries->put($dependent->getKey(), $dependent);
            }
        }

        // Clear the restrictive self-references only on rows being deleted.
        Lancamento::whereKey($entries->keys()->all())->toBase()->update([
            'cobranca_de' => null,
            'estorno_de' => null,
        ]);

        $entries->each(fn (Lancamento $record) => $record->delete());
    }

    private static function restoreOutstandingAmount(Lancamento $origin, Lancamento $payment): void
    {
        foreach ($payment->items()->get() as $paymentItem) {
            $remaining = $paymentItem->valor;
            $originItems = $origin->items()
                ->where('nome', $paymentItem->nome)
                ->where('categoria_lancamento_id', $paymentItem->categoria_lancamento_id)
                ->where('campista_id', $paymentItem->campista_id)
                ->get();

            foreach ($originItems as $originItem) {
                $restored = min($remaining, max(0, $originItem->valor_original - $originItem->valor));
                if ($restored > 0) {
                    $originItem->valor += $restored;
                    $originItem->save();
                    $remaining -= $restored;
                }
            }

            if ($remaining > 0) {
                $origin->items()->create([
                    'nome' => $paymentItem->nome,
                    'categoria_lancamento_id' => $paymentItem->categoria_lancamento_id,
                    'campista_id' => $paymentItem->campista_id,
                    'valor' => $remaining,
                ]);
            }
        }

        $origin->valor += $payment->valor;
        $origin->save();
    }
}
