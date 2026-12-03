<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Filament\Forms\FamilyRegistrationForm;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\CampistaResource\CampistaForm;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\FamilyRegistration;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class EditCampista extends EditRecord
{
    protected static string $resource = CampistaResource::class;

    public function getTitle(): string
    {
        return 'Editar inscrição · '.$this->getRecord()->nome;
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()->label('Ver ficha')->icon('heroicon-o-identification')];
    }

    public function form(Schema $form): Schema
    {
        return $form->columns(1)->components([
            Tabs::make('Dados da inscrição')->tabs([
                Tab::make('Família')->icon('heroicon-o-home')
                    ->columns(2)->schema(FamilyRegistrationForm::familyFields()),
                Tab::make('Integrantes')->icon('heroicon-o-user-group')->schema([
                    FamilyRegistrationForm::members()->collapsible()->collapsed()
                        ->itemLabel(fn (array $state) => filled($state['nome'] ?? null) ? $state['nome'] : 'Novo integrante'),
                ]),
                Tab::make('Endereço')->icon('heroicon-o-map-pin')
                    ->columns(2)->schema(FamilyRegistrationForm::addressFields()),
                Tab::make('Inscrição e pagamento')->icon('heroicon-o-credit-card')
                    ->schema(CampistaForm::getFormInformacaoInscricao()),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['form_data'] = ParishCommunityLabels::familyParticipation($data['form_data'] ?? []);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return FamilyRegistration::save($record, $data);
    }
}
