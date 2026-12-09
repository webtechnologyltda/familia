<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Enums\RoleEnum;
use App\Models\Audit;
use App\Models\Role;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RolesRelationManager extends RelationManager
{
    protected static string $relationship = 'roles';

    protected static ?string $title = 'Grupos de Permissões';

    protected static ?string $label = 'Grupo de Permissão';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->hasRole('Super Administrador') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Grupo de Permissão'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                $this->attachRoleAction()
                    ->recordSelect(
                        fn (Select $select) => $select->placeholder('Selecione um Perfil'),
                    )
                    ->preloadRecordSelect(),
            ])
            ->actions([
                DetachAction::make()->databaseTransaction()
                    ->after(fn (Role $record) => Audit::recordEvent($this->getOwnerRecord(), 'detach', ['roles' => [$record->name]]))
                    ->hidden(fn ($record) => ($record->name === RoleEnum::Financeiro->getLabel()
                        && ($record->user_id === auth()->user()->id || $record->user_id === 1))),
            ])
            ->bulkActions([])
            ->emptyStateActions([
                $this->attachRoleAction()->preloadRecordSelect(),
            ]);
    }

    private function attachRoleAction(): AttachAction
    {
        return AttachAction::make()->databaseTransaction()
            ->after(fn (Role $record) => Audit::recordEvent($this->getOwnerRecord(), 'attach', after: ['roles' => [$record->name]]));
    }
}
