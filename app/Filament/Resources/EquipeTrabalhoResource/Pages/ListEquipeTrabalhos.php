<?php

namespace App\Filament\Resources\EquipeTrabalhoResource\Pages;

use App\Filament\Actions\ImportTeamSpreadsheet;
use App\Filament\Resources\EquipeTrabalhoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEquipeTrabalhos extends ListRecords
{
    protected static string $resource = EquipeTrabalhoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportTeamSpreadsheet::make(),
            Actions\CreateAction::make(),
        ];
    }
}
