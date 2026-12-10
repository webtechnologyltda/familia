<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Actions\DeleteLedgerEntry;
use App\Filament\Resources\LancamentoResource;
use App\Support\Financeiro\LedgerItems;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLancamento extends EditRecord
{
    protected static string $resource = LancamentoResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        $this->getRecord()->loadMissing('payments');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteLedgerEntry::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['valor'] = $this->record->totalAmount();
        $data['items'] = $this->record->items->map(fn ($item) => [
            'nome' => $item->nome,
            'categoria_lancamento_id' => $item->categoria_lancamento_id,
            'campista_id' => $item->campista_id,
            'valor' => $item->valor_original ?? $item->valor,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return LedgerItems::save($record, $data, auth()->id());
    }
}
