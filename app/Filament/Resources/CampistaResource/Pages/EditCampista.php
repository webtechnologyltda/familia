<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Filament\Actions\DeleteRegistrationAction;
use App\Filament\Actions\ReplaceFamilyPhoto;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\CampistaResource\CampistaForm;
use App\Models\Campista;
use App\Support\Campistas\FamilyLedgerEntries;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\FamilyRegistration;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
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
        return [
            ViewAction::make()->label('Ver ficha')->icon('heroicon-o-identification'),
            DeleteRegistrationAction::make(),
        ];
    }

    public function replaceFamilyPhotoAction(): Action
    {
        return ReplaceFamilyPhoto::make();
    }

    public function form(Schema $form): Schema
    {
        return $form->columns(1)->components([
            Section::make('Inscrição')->columns(['sm' => 2])
                ->schema(CampistaForm::getFormInformacaoInscricao()),
            View::make('filament.campistas.partials.family-sheet-header')
                ->viewData(fn (Campista $record): array => ['family' => $record]),
            Grid::make(['lg' => 3])
                ->extraAttributes(['class' => 'family-sheet-editor'])
                ->schema([
                    Section::make('Integrantes da família')
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->schema([
                            FamilyRegistrationForm::members(collectSex: true)->hiddenLabel()->collapsible()
                                ->itemLabel(fn (array $state) => filled($state['nome'] ?? null) ? $state['nome'] : 'Novo integrante'),
                        ]),
                    Group::make([
                        Section::make('Dados da família')->schema([FamilyRegistrationForm::familyNameField()]),
                        Section::make('Participação da família')->schema(FamilyRegistrationForm::participationFields()),
                        Section::make('Contato e endereço')->columns(['sm' => 2])->schema([
                            ...FamilyRegistrationForm::contactFields(),
                            ...FamilyRegistrationForm::addressFields(),
                        ]),
                        View::make('filament.campistas.partials.family-ledger')
                            ->viewData(fn (Campista $record): array => [
                                'ledgerEntries' => FamilyLedgerEntries::visibleTo(auth()->user(), $record),
                            ]),
                    ])->columnSpan(1),
                ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['form_data'] = ParishCommunityLabels::familyParticipation($data['form_data'] ?? []);
        unset($data['avatar_url'], $data['forma_pagamento'], $data['dia_pagamento'], $data['form_data']['comprovante'], $data['form_data']['comprovante_nome']);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['avatar_url']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return FamilyRegistration::save($record, $data);
    }
}
