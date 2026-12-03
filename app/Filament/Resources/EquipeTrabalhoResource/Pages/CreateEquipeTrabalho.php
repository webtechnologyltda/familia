<?php

namespace App\Filament\Resources\EquipeTrabalhoResource\Pages;

use App\Filament\Resources\EquipeTrabalhoResource;
use App\Models\EquipeTrabalho;
use App\Support\FamilyRegistration;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEquipeTrabalho extends CreateRecord
{
    protected static string $resource = EquipeTrabalhoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return FamilyRegistration::save(new EquipeTrabalho, $data);
    }
}
