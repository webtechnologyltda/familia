<?php

namespace App\Filament\Resources;

use App\Filament\Actions\ExportRegistrationData;
use App\Filament\Resources\EquipeTrabalhoResource\EquipeTrabalhoForm;
use App\Filament\Resources\EquipeTrabalhoResource\EquipeTrabalhoTable;
use App\Filament\Resources\EquipeTrabalhoResource\Pages;
use App\Models\EquipeTrabalho;
use App\Settings\GeneralSettings;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class EquipeTrabalhoResource extends Resource
{
    public const string DEFAULT_AVATAR = 'img/equipe-padrao.svg';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function canViewAny(): bool
    {
        return app(GeneralSettings::class)->equipe_trabalho_habilitada && parent::canViewAny();
    }

    protected static ?string $model = EquipeTrabalho::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Gestão Acampamento';

    protected static ?string $label = 'Inscrição - Equipe de Trabalho';

    protected static ?string $pluralLabel = 'Inscrições - Equipe de Trabalho';

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema(
                EquipeTrabalhoForm::getFormUpdate($form->getRecord()),
            );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(
                EquipeTrabalhoTable::getColumns()
            )
            ->filters([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                ExportRegistrationData::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEquipeTrabalhos::route('/'),
            'create' => Pages\CreateEquipeTrabalho::route('/create'),
            'view' => Pages\ViewEquipeTrabalho::route('/{record}'),
            'edit' => Pages\EditEquipeTrabalho::route('/{record}/edit'),
        ];
    }
}
