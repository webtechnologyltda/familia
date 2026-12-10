<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos\RelationManagers;

use App\Filament\Resources\EquipeTrabalhoResource;
use App\Models\EquipeTrabalho;
use App\Support\FamilyRegistration;
use Filament\Actions\AssociateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class EquipeTrabalhosRelationManager extends RelationManager
{
    protected static string $relationship = 'equipeTrabalhos';

    protected static ?string $title = 'Inscrições da equipe de trabalho';

    protected static ?string $relatedResource = EquipeTrabalhoResource::class;

    #[\Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && EquipeTrabalhoResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->inverseRelationship('grupoEquipeTrabalho')
            ->headerActions([
                AssociateAction::make()
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord())
                        && (auth()->user()?->can('update_equipe_trabalho') ?? false))
                    ->label('Vincular inscrição')
                    ->modalHeading('Vincular inscrição ao grupo de equipe de trabalho')
                    ->modalSubmitActionLabel('Vincular')
                    ->recordSelectSearchColumns(['nome', 'descricao'])
                    ->recordSelect(fn (Select $select): Select => $select
                        ->placeholder('Selecione uma inscrição'))
                    ->using(function (EquipeTrabalho $record): bool {
                        $data = ['grupo_equipe_trabalho_id' => $this->getOwnerRecord()->getKey()];

                        if (empty($record->form_data['familiares'])) {
                            return $record->update($data);
                        }

                        FamilyRegistration::save($record, $data);

                        return true;
                    }),
            ]);
    }
}
