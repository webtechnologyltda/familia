<?php

namespace App\Filament\Resources\RecebimentoCartaos\Pages;

use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use Filament\Resources\Pages\ListRecords;

class ListRecebimentoCartaos extends ListRecords
{
    protected static string $resource = RecebimentoCartaoResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
