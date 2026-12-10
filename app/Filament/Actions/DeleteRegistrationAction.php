<?php

namespace App\Filament\Actions;

use App\Actions\DeleteFamilyRegistration;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use Filament\Actions\DeleteAction;

class DeleteRegistrationAction extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Excluir inscrição')
            ->modalDescription('A inscrição e os lançamentos vinculados serão excluídos definitivamente. A tribo e o grupo da equipe serão preservados.')
            ->using(function (Campista|EquipeTrabalho $record): bool {
                DeleteFamilyRegistration::execute($record);

                return true;
            });
    }
}
