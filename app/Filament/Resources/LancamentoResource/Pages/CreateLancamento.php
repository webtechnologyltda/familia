<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Resources\LancamentoResource;
use App\Models\Lancamento;
use App\Support\Financeiro\LedgerItems;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLancamento extends CreateRecord
{
    use Concerns\HasLancamentoHelpAction;

    protected function getHeaderActions(): array
    {
        return [$this->lancamentoHelpAction()];
    }

    protected static string $resource = LancamentoResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): Model
    {
        return LedgerItems::save(new Lancamento, $data, auth()->id());
    }
}
