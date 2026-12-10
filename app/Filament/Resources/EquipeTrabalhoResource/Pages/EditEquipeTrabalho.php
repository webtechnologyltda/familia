<?php

namespace App\Filament\Resources\EquipeTrabalhoResource\Pages;

use App\Filament\Actions\DeleteRegistrationAction;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\FamilyRegistration;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditEquipeTrabalho extends EditRecord
{
    protected static string $resource = EquipeTrabalhoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteRegistrationAction::make()];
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
