<?php

namespace App\Filament\Actions;

use App\Actions\Reports\EnsureReportExportAction;
use App\Models\Lancamento;
use App\Support\Reports\ExportRequestNotification;
use Filament\Actions\BulkAction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ExportFinancialEntries
{
    public static function make(): BulkAction
    {
        return BulkAction::make('exportar')
            ->label('Exportar CSV')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn () => Gate::allows('export', Lancamento::class))
            ->action(function (Collection $records, EnsureReportExportAction $exports): void {
                ExportRequestNotification::send($exports->executeFinancial(auth()->user(), $records));
            });
    }
}
