<?php

namespace App\Filament\Resources\EquipeTrabalhoResource\Pages;

use App\Filament\Resources\EquipeTrabalhoResource;
use App\Support\FamilyRegistration;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditEquipeTrabalho extends EditRecord
{
    protected static string $resource = EquipeTrabalhoResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return FamilyRegistration::save($record, $data);
    }
}
