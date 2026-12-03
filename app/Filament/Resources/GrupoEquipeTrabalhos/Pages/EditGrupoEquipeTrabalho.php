<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos\Pages;

use App\Filament\Resources\GrupoEquipeTrabalhos\GrupoEquipeTrabalhoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGrupoEquipeTrabalho extends EditRecord
{
    protected static string $resource = GrupoEquipeTrabalhoResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
