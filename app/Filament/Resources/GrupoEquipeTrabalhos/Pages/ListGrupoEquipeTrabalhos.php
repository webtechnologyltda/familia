<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos\Pages;

use App\Filament\Resources\GrupoEquipeTrabalhos\GrupoEquipeTrabalhoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGrupoEquipeTrabalhos extends ListRecords
{
    protected static string $resource = GrupoEquipeTrabalhoResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
