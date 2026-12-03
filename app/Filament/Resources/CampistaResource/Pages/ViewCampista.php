<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Filament\Resources\CampistaResource;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewCampista extends ViewRecord
{
    protected static string $resource = CampistaResource::class;

    public function getTitle(): string
    {
        return 'Ficha de inscrição';
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->label('Editar inscrição')->icon('heroicon-o-pencil-square')];
    }

    public function form(Schema $form): Schema
    {
        return $form->columns(1)->components([
            View::make('filament.campistas.family-profile')
                ->viewData(fn () => ['family' => $this->getRecord()]),
            Section::make('Comprovantes de pagamento')
                ->description($this->getRecord()->form_data['comprovante_nome'] ?? null)
                ->visible(fn () => filled($this->getRecord()->form_data['comprovante'] ?? null))
                ->schema([
                    FileUpload::make('form_data.comprovante')->hiddenLabel()->multiple()
                        ->disabled()->openable()->downloadable(),
                ]),
        ]);
    }
}
