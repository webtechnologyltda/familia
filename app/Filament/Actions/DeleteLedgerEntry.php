<?php

namespace App\Filament\Actions;

use App\Actions\DeleteLancamento;
use App\Models\Lancamento;
use Filament\Actions\DeleteAction;

final class DeleteLedgerEntry extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->modalDescription('O lançamento e seus pagamentos, estornos, itens e repasses vinculados serão excluídos definitivamente.')
            ->using(function (Lancamento $record): bool {
                DeleteLancamento::execute($record);

                return true;
            });
    }
}
