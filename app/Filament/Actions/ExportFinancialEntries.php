<?php

namespace App\Filament\Actions;

use App\Models\Lancamento;
use Filament\Actions\BulkAction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ExportFinancialEntries
{
    public static function make(): BulkAction
    {
        return BulkAction::make('exportar')->label('Exportar CSV')
            ->authorize(fn () => Gate::allows('export', Lancamento::class))
            ->action(function (Collection $records) {
                $records->loadMissing(['categoria', 'items.categoria']);

                return response()->streamDownload(function () use ($records) {
                    $output = fopen('php://output', 'wb');
                    fputcsv($output, ['Código', 'Data', 'Nome', 'Categoria', 'Tipo', 'Status', 'Pagamento', 'Valor (R$)', 'Lote'], ';', '"', '');
                    foreach ($records as $entry) {
                        $fields = [$entry->id, $entry->data, self::text($entry->nome), self::text($entry->categoryNames()), $entry->tipo->getLabel(), $entry->status->getLabel(), $entry->forma_pagamento?->getLabel(), number_format($entry->valor / 100, 2, ',', ''), $entry->lote_pagamento];
                        fputcsv($output, $fields, ';', '"', '');
                    }
                    fclose($output);
                }, 'lancamentos.csv');
            });
    }

    private static function text(?string $value): string
    {
        return preg_match('/^[=+@\-\s]/u', $value ?? '') ? "'".$value : (string) $value;
    }
}
