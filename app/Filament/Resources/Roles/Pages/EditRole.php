<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\Permissions\SaveAccessProfile;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Excluir perfil')];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SaveAccessProfile::class)->save($record, $data);
    }
}
