<?php

namespace App\Filament\Resources\EquipeTrabalhoResource\Pages;

use App\Filament\Actions\DeleteRegistrationAction;
use App\Filament\Actions\ExportRegistrationData;
use App\Filament\Resources\EquipeTrabalhoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEquipeTrabalho extends ViewRecord
{
    protected static string $resource = EquipeTrabalhoResource::class;

    #[\Override]
    public function getTitle(): string
    {
        return 'Família '.$this->getRecord()->nome;
    }

    #[\Override]
    public function getSubheading(): ?string
    {
        return 'Visualização dos dados da inscrição da equipe de trabalho.';
    }

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Editar inscrição')
                ->icon('heroicon-o-pencil-square'),
            ExportRegistrationData::forRecord(),
            DeleteRegistrationAction::make(),
        ];
    }
}
