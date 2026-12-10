<?php

namespace App\Support\Reports;

use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

final class QueuedFinancialExport
{
    public const string FILTER_KEY = '_financial_export';

    public static function filters(User $user, Collection $records): array
    {
        Gate::forUser($user)->authorize('export', Lancamento::class);
        self::authorizeRecords($user, $records);

        return [self::FILTER_KEY => [
            'record_ids' => $records->map(fn (Lancamento $entry): int => $entry->getKey())->unique()->values()->all(),
        ]];
    }

    public static function authorizeDownload(User $user, array $filters): void
    {
        self::records($user, $filters);
    }

    public static function render(User $user, array $filters): string
    {
        $records = self::records($user, $filters)->loadMissing(['categoria', 'items.categoria', 'payments']);
        $output = fopen('php://temp', 'w+b');
        if ($output === false) {
            throw new RuntimeException('Não foi possível abrir o arquivo de exportação.');
        }

        try {
            fputcsv($output, ['Código', 'Data', 'Descrição do lançamento', 'Categoria', 'Tipo', 'Status', 'Pagamento', 'Valor (R$)', 'Lote', 'Já pago (R$)', 'Em aberto (R$)'], ';', '"', '');
            foreach ($records as $entry) {
                $value = $entry->valor < 0 ? -$entry->totalAmount() : $entry->totalAmount();
                fputcsv($output, [
                    $entry->id, $entry->data, self::text($entry->nome), self::text($entry->categoryNames()),
                    $entry->tipo->getLabel(), $entry->settlementStatus()?->getLabel(), $entry->paymentMethodLabel(),
                    number_format($value / 100, 2, ',', ''), $entry->lote_pagamento,
                    number_format($entry->paidAmount() / 100, 2, ',', ''),
                    number_format($entry->outstandingAmount() / 100, 2, ',', ''),
                ], ';', '"', '');
            }
            rewind($output);
            $contents = stream_get_contents($output);
            if ($contents === false) {
                throw new RuntimeException('Não foi possível ler o arquivo de exportação.');
            }

            return $contents;
        } finally {
            fclose($output);
        }
    }

    private static function records(User $user, array $filters): EloquentCollection
    {
        Gate::forUser($user)->authorize('export', Lancamento::class);

        $ids = $filters[self::FILTER_KEY]['record_ids'] ?? [];
        abort_unless(is_array($ids) && $ids !== [] && array_is_list($ids) && array_all($ids, fn ($id): bool => is_int($id)), 403);

        $records = Lancamento::findMany($ids)->keyBy('id');
        abort_unless($records->count() === count($ids), 403);

        self::authorizeRecords($user, $records);
        $order = array_flip($ids);

        return $records->sortBy(fn (Lancamento $entry): int => $order[$entry->getKey()])->values();
    }

    private static function authorizeRecords(User $user, Collection $records): void
    {
        $gate = Gate::forUser($user);
        abort_unless($records->isNotEmpty()
            && $records->every(fn (Lancamento $entry): bool => $gate->allows('view', $entry)), 403);
    }

    private static function text(?string $value): string
    {
        return preg_match('/^[=+@\-\s]/u', $value ?? '') ? "'".$value : (string) $value;
    }
}
