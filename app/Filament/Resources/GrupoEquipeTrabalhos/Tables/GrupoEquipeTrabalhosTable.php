<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GrupoEquipeTrabalhosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->disk('public')
                    ->square()
                    ->size(60)
                    ->extraImgAttributes(['class' => 'rounded-xl'])
                    ->label('Imagem'),

                TextColumn::make('nome')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_equipe_externa')
                    ->label('Equipe externa')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('equipe_trabalhos_count')
                    ->label('Inscrições')
                    ->counts('equipeTrabalhos')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->label('Criado em')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->label('Atualizado em')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_equipe_externa')
                    ->label('Equipe externa'),

                TernaryFilter::make('deleted_at')
                    ->label('Excluído')
                    ->placeholder('Somente ativos')
                    ->trueLabel('Com excluídos')
                    ->falseLabel('Somente excluídos')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->withoutGlobalScope(SoftDeletingScope::class),
                        false: fn (Builder $query): Builder => $query
                            ->withoutGlobalScope(SoftDeletingScope::class)
                            ->whereNotNull('grupo_equipe_trabalhos.deleted_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->defaultSort('nome')
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar'),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
