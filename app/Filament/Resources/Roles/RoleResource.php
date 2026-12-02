<?php

namespace App\Filament\Resources\Roles;

use App\Models\Role;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $modelLabel = 'Perfil de acesso';

    protected static ?string $pluralModelLabel = 'Perfis de acesso';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrativo';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('Super Administrador') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->unique(ignoreRecord: true)->disabled(fn (?Role $record) => $record?->isSystem() ?? false),
            CheckboxList::make('permissions')->label('Permissões')->relationship('permissions', 'name')->searchable()->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Nome')->searchable(), TextColumn::make('permissions_count')->label('Permissões')->counts('permissions')])
            ->recordActions([EditAction::make()->authorize(fn () => static::canAccess())->visible(fn (Role $record) => ! $record->isSuperAdministrator())]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRoles::route('/')];
    }
}
