<?php

namespace App\Filament\Resources\TriboResource\RelationManagers;

use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\TriboResource\Tables\FamilySelectionTable;
use App\Models\Campista;
use App\Models\Tribo;
use App\Filament\Tables\Columns\RegistrationPhonesColumn;
use Filament\Actions\Action;
use Filament\Forms\Components\TableSelect;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CampistasRelationManager extends RelationManager
{
    protected static string $relationship = 'campistas';

    protected static ?string $title = 'Famílias da tribo';

    protected static ?string $label = 'Campista';

    protected static ?string $pluralLabel = 'Campistas';

    protected static string|\BackedEnum|null $icon = 'heroicon-s-user-group';

    #[\Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && CampistaResource::canViewAny();
    }

    #[\Override]
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof Tribo) {
            return null;
        }

        return (string) $ownerRecord->campistas()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->heading('Famílias da tribo')
            ->description('Inscrições de campistas vinculadas a esta tribo.')
            ->recordUrl(fn (Campista $record): string => CampistaResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('Cód.')
                    ->sortable()
                    ->visibleFrom('md'),

                ImageColumn::make('avatar_url')
                    ->state(fn (Campista $record): ?string => filter_var($record->avatar_url, FILTER_VALIDATE_URL) ? null : $record->avatar_url)
                    ->disk('public')
                    ->square()
                    ->alignCenter()
                    ->size(48)
                    ->grow(false)
                    ->defaultImageUrl(asset('img/logo.webp'))
                    ->label('Foto'),

                TextColumn::make('nome')
                    ->label('Família')
                    ->searchable()
                    ->sortable(),

                RegistrationPhonesColumn::make('telefones')
                    ->visibleFrom('lg'),

                IconColumn::make('status')
                    ->alignCenter()
                    ->tooltip(fn ($state) => $state?->getLabel())
                    ->label('Status'),

                TextColumn::make('forma_pagamento')
                    ->badge()
                    ->alignCenter()
                    ->label('Pagamento')
                    ->visibleFrom('md'),

                IconColumn::make('presenca')
                    ->label('Presença')
                    ->alignCenter()
                    ->boolean()
                    ->visibleFrom('md'),
            ])
            ->filters([])
            ->headerActions([$this->associateFamiliesAction()])
            ->actions([
                Action::make('view')
                    ->label('Visualizar inscrição')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->tooltip('Visualizar inscrição')
                    ->url(fn (Campista $record): string => CampistaResource::getUrl('view', ['record' => $record])),
            ])
            ->bulkActions([])
            ->emptyStateHeading('Nenhum campista nesta tribo')
            ->emptyStateDescription('Campistas aparecem aqui quando a inscrição está vinculada a esta tribo.')
            ->defaultSort('nome');
    }

    private function associateFamiliesAction(): Action
    {
        return Action::make('associateFamilies')
            ->label('Vincular famílias')
            ->icon('heroicon-o-user-plus')
            ->authorize(fn (): bool => ! $this->isReadOnly()
                && Gate::allows('update', $this->getOwnerRecord())
                && CampistaResource::canViewAny()
                && Gate::any(['update_campista', 'updateTribo_campista']))
            ->modalHeading('Vincular famílias à tribo')
            ->modalDescription('Famílias selecionadas que já têm outra tribo serão transferidas.')
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Vincular selecionadas')
            ->schema([
                TableSelect::make('familyIds')
                    ->label('Famílias')
                    ->hiddenLabel()
                    ->tableConfiguration(FamilySelectionTable::class)
                    ->tableArguments(fn (): array => ['tribeId' => $this->getOwnerRecord()->getKey()])
                    ->multiple()
                    ->default([])
                    ->required(),
            ])
            ->databaseTransaction()
            ->successNotificationTitle('Famílias vinculadas à tribo')
            ->action(function (array $data): void {
                $validated = Validator::make($data, [
                    'familyIds' => ['required', 'array', 'list'],
                    'familyIds.*' => ['required', 'integer', 'distinct', 'min:1'],
                ])->validate();
                $tribe = Tribo::query()->lockForUpdate()->findOrFail($this->getOwnerRecord()->getKey());
                Gate::authorize('update', $tribe);
                $families = CampistaResource::getEloquentQuery()
                    ->whereKey($validated['familyIds'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                abort_unless($families->count() === count($validated['familyIds']), 404);

                foreach ($families as $family) {
                    abort_unless(Gate::allows('update', $family) || Gate::allows('updateTribo_campista'), 403);
                    $family->tribo()->associate($tribe);
                    if ($family->isDirty('tribo_id')) {
                        $family->save();
                    }
                }
            });
    }
}
