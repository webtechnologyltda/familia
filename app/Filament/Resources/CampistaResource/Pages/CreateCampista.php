<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Filament\Resources\CampistaResource;
use App\Models\Campista;
use App\Support\FamilyRegistration;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCampista extends CreateRecord
{
    protected static string $resource = CampistaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return FamilyRegistration::save(new Campista, $data);
    }
}
