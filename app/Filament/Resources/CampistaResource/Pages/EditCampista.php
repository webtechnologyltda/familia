<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Filament\Resources\CampistaResource;
use App\Support\FamilyRegistration;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCampista extends EditRecord
{
    protected static string $resource = CampistaResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return FamilyRegistration::save($record, $data);
    }
}
