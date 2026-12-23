<?php

namespace App\Filament\Resources\TriboResource\RelationManagers;

use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Tables\Columns\RegistrationPhonesColumn;
use App\Models\EquipeTrabalho;
use App\Models\Tribo;
use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\DissociateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class EquipeTrabalhosRelationManager extends RelationManager
{
    protected static string $relationship = 'equipeTrabalhos';

    protected static ?string $title = 'Equipe de trabalho da tribo';

    protected static ?string $label = 'Servo';

    protected static ?string $pluralLabel = 'Servos';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-user-group';

    #[\Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && EquipeTrabalhoResource::canViewAny();
    }

    #[\Override]
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof Tribo) {
            return null;
        }

        return (string) self::servoQuery($ownerRecord->equipeTrabalhos()->getQuery())->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->inverseRelationship('tribo')
            ->modifyQueryUsing(fn (Builder $query): Builder => self::servoQuery($query))
            ->heading('Equipe de trabalho da tribo')
            ->description('Servos e voluntários vinculados a esta tribo.')
            ->recordUrl(fn (EquipeTrabalho $record): string => EquipeTrabalhoResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('Cód.')
                    ->sortable()
                    ->visibleFrom('md'),

                ImageColumn::make('avatar_url')
                    ->state(fn (EquipeTrabalho $record): ?string => filter_var($record->avatar_url, FILTER_VALIDATE_URL) ? null : $record->avatar_url)
                    ->disk('public')
                    ->square()
                    ->alignCenter()
                    ->size(48)
                    ->grow(false)
                    ->defaultImageUrl(asset(EquipeTrabalhoResource::DEFAULT_AVATAR))
                    ->label('Foto'),

                TextColumn::make('nome')
                    ->label('Servo')
                    ->searchable()
                    ->sortable(),

                RegistrationPhonesColumn::make('telefones')
                    ->visibleFrom('lg'),

                IconColumn::make('status')
                    ->alignCenter()
                    ->tooltip(fn ($state) => $state?->getLabel())
                    ->label('Status'),

            ])
            ->filters([])
            ->headerActions([
                AssociateAction::make()
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord())
                        && (auth()->user()?->can('update_equipe::trabalho') ?? false))
                    ->label('Vincular servo')
                    ->modalHeading('Vincular servo à tribo')
                    ->modalSubmitActionLabel('Vincular')
                    ->multiple()
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => self::servoQuery($query))
                    ->recordSelectSearchColumns(['nome', 'descricao'])
                    ->recordSelect(fn (Select $select): Select => $select
                        ->placeholder('Selecione um servo')
                        ->multiple()),
            ])
            ->actions([
                Action::make('view')
                    ->label('Visualizar servo')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->tooltip('Visualizar servo')
                    ->url(fn (EquipeTrabalho $record): string => EquipeTrabalhoResource::getUrl('view', ['record' => $record])),

                DissociateAction::make()
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord())
                        && (auth()->user()?->can('update_equipe::trabalho') ?? false))
                    ->label('Desvincular da tribo')
                    ->iconButton()
                    ->tooltip('Desvincular da tribo'),
            ])
            ->bulkActions([])
            ->emptyStateHeading('Nenhum servo nesta tribo')
            ->emptyStateDescription('Vincule servos já inscritos a esta tribo.')
            ->defaultSort('nome');
    }

    /**
     * @param  Builder<EquipeTrabalho>  $query
     * @return Builder<EquipeTrabalho>
     */
    private static function servoQuery(Builder $query): Builder
    {
        return $query->whereHas(
            'grupoEquipeTrabalho',
            fn (Builder $query): Builder => $query->where('nome', 'like', '%Servo%'),
        );
    }
}
