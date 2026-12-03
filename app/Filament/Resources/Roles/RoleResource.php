<?php

namespace App\Filament\Resources\Roles;

use App\Models\Role;
use App\Support\Permissions\PermissionCatalog;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Perfil de acesso';

    protected static ?string $pluralModelLabel = 'Perfis de acesso';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrativo';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nome do perfil')->required()->maxLength(255)
                ->unique(ignoreRecord: true)->disabled(fn (?Role $record) => $record?->isSystem() ?? false),
            ViewField::make('access')->label('Permissões')->view('filament.roles.permissions')
                ->default([])->afterStateHydrated(function (ViewField $component, ?Role $record) {
                    $component->state($record?->isSuperAdministrator()
                        ? PermissionCatalog::names()
                        : array_values(array_intersect($record?->permissions()->pluck('name')->all() ?? [], PermissionCatalog::names())));
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Perfil')->searchable()->sortable(),
            TextColumn::make('permissions_count')->label('Permissões')->counts('permissions')
                ->formatStateUsing(fn ($state, Role $record) => $record->isSuperAdministrator() ? 'Acesso total' : $state),
            TextColumn::make('users_count')->label('Usuários')->counts('users'),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'view' => Pages\ViewRole::route('/{record}'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
