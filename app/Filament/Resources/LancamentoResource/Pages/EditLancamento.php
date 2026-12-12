<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Actions\DeleteLedgerEntry;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\LinkedRegistrations;
use App\Support\Financeiro\LedgerItems;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Unexposed;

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

    #[Computed]
    #[Unexposed]
    public function linkedRegistrations(): array
    {
        return LinkedRegistrations::forEntry($this->getRecord())['registrations'];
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
        LedgerItems::save($record, $data, auth()->id());
        unset($this->linkedRegistrations);

        return $record->refresh();
    }
}
