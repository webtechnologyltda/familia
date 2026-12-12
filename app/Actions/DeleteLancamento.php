<?php

namespace App\Actions;

use App\Enums\StatusLacamento;
use App\Models\Lancamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeleteLancamento
{
    public static function execute(Lancamento $entry): void
    {
        DB::transaction(function () use ($entry): void {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();

            $origin = $entry->paymentOrigin()->lockForUpdate()->first();
            $entry = Lancamento::lockForUpdate()->findOrFail($entry->getKey());

            self::restoreOutstandingAmount($origin, $entry);
            self::deleteWithDependents($entry);
        }, attempts: 3);
    }

    /** @param  array<int, int|string>  $ids */
    public static function executeMany(array $ids): void
    {
        Gate::authorize('deleteAny', Lancamento::class);

        DB::transaction(function () use ($ids): void {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();

            $entries = Lancamento::orderBy('id')->lockForUpdate()->findOrFail($ids);
            Gate::authorize('deleteAny', [Lancamento::class, $entries]);

            $originIds = $entries->pluck('cobranca_de')->filter()->diff($ids);
            if ($originIds->isNotEmpty()) {
                $origins = Lancamento::whereKey($originIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($entries as $entry) {
                    self::restoreOutstandingAmount($origins->get($entry->cobranca_de), $entry);
                }
            }

            self::deleteWithDependents(...$entries);
        }, attempts: 3);
    }

    /** The caller holds locks on the entries and owns the transaction. */
    public static function deleteWithDependents(Lancamento ...$selected): void
    {
        $entries = collect($selected)->keyBy('id');
        $pending = $entries->keys()->all();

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

    private static function restoreOutstandingAmount(?Lancamento $origin, Lancamento $payment): void
    {
        if (! $origin || $origin->status === StatusLacamento::Pago || $payment->status !== StatusLacamento::Pago) {
            return;
        }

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
