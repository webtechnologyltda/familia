<?php

namespace App\Filament\Resources\CategoriaLancamentoResource\Pages;

use App\Filament\Resources\CategoriaLancamentoResource;
use App\Models\CategoriaLancamento;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/** @property CategoriaLancamento $record */
class EditCategoriaLancamento extends EditRecord
{
    protected static string $resource = CategoriaLancamentoResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => ! $this->record->isSystemDefault() && ! \App\Models\Lancamento::withCategories([$this->record->id])->exists()),
        ];
    }

    #[\Override]
    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Categoria de lançamento salva')
            ->body('As alterações foram aplicadas.');
    }
}
