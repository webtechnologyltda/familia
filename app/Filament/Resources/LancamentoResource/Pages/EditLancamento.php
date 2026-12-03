<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Resources\LancamentoResource;
use App\Support\Financeiro\LedgerItems;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLancamento extends EditRecord
{
    use Concerns\HasLancamentoHelpAction;

    protected static string $resource = LancamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->lancamentoHelpAction(),
            Actions\DeleteAction::make()->visible(fn () => ! $this->record->registration_id && ! $this->record->estorno_de && ! $this->record->cobranca_de),
        ];
    }

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items->map(fn ($item) => [
            'nome' => $item->nome,
            'categoria_lancamento_id' => $item->categoria_lancamento_id,
            'valor' => $item->valor,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return LedgerItems::save($record, $data, auth()->id());
    }
}
