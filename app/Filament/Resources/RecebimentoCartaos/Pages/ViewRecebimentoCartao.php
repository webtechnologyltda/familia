<?php

namespace App\Filament\Resources\RecebimentoCartaos\Pages;

use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRecebimentoCartao extends ViewRecord
{
    protected static string $resource = RecebimentoCartaoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
