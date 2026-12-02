<?php

namespace App\Filament\Actions;

use Filament\Actions\BulkAction;
use Illuminate\Support\Collection;

class ExportRegistrationData
{
    public static function make(): BulkAction
    {
        return BulkAction::make('exportar')
            ->label('Exportar CSV')
            ->visible(fn ($livewire) => auth()->user()->can('export', $livewire->getModel()))
            ->action(function (Collection $records) {
                foreach ($records as $record) {
                    abort_unless(auth()->user()->can('export', $record::class), 403);
                }

                return response()->streamDownload(function () use ($records) {
                    $output = fopen('php://output', 'wb');
                    fputcsv($output, ['Código', 'Nome', 'Status', 'Integrantes', 'Valor em centavos'], ';', '"', '');
                    foreach ($records as $record) {
                        $name = $record->nome;
                        fputcsv($output, [$record->id, preg_match('/^[=+@\-\s]/u', $name) ? "'".$name : $name, $record->status?->getLabel(), count($record->form_data['familiares'] ?? []), $record->valor], ';', '"', '');
                    }
                    fclose($output);
                }, 'registros.csv');
            });
    }
}
