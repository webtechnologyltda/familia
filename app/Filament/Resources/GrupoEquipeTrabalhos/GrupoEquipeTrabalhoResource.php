<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos;

use App\Filament\Resources\GrupoEquipeTrabalhos\Pages\CreateGrupoEquipeTrabalho;
use App\Filament\Resources\GrupoEquipeTrabalhos\Pages\EditGrupoEquipeTrabalho;
use App\Filament\Resources\GrupoEquipeTrabalhos\Pages\ListGrupoEquipeTrabalhos;
use App\Filament\Resources\GrupoEquipeTrabalhos\RelationManagers\EquipeTrabalhosRelationManager;
use App\Filament\Resources\GrupoEquipeTrabalhos\Schemas\GrupoEquipeTrabalhoForm;
use App\Filament\Resources\GrupoEquipeTrabalhos\Tables\GrupoEquipeTrabalhosTable;
use App\Models\GrupoEquipeTrabalho;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class GrupoEquipeTrabalhoResource extends Resource
{
    protected static ?string $model = GrupoEquipeTrabalho::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Gestão Acampamento';

    protected static ?string $label = 'Grupo de equipe de trabalho';

    protected static ?string $pluralLabel = 'Grupos de equipe de trabalho';

    protected static ?string $navigationLabel = 'Grupos de equipe de trabalho';

    protected static ?int $navigationSort = 10;

    #[\Override]
    public static function form(Schema $schema): Schema
    {
        return GrupoEquipeTrabalhoForm::configure($schema);
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return GrupoEquipeTrabalhosTable::configure($table);
    }

    #[\Override]
    public static function getRelations(): array
    {
        return [
            EquipeTrabalhosRelationManager::class,
        ];
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListGrupoEquipeTrabalhos::route('/'),
            'create' => CreateGrupoEquipeTrabalho::route('/create'),
            'edit' => EditGrupoEquipeTrabalho::route('/{record}/edit'),
        ];
    }

    /** @return list<string> */
    public static function getPermissionPrefixes(): array
    {
        return [
            'view_any',
            'view',
            'create',
            'update',
            'delete',
            'delete_any',
            'restore',
            'restore_any',
            'force_delete',
            'force_delete_any',
            'replicate',
            'reorder',
        ];
    }
}
