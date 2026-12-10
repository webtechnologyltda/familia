<?php

namespace App\Filament\Resources\TriboResource\Tables;

use App\Filament\Resources\CampistaResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FamilySelectionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => CampistaResource::getEloquentQuery()
                ->with('tribo')
                ->where(fn (Builder $query): Builder => $query->whereNull('tribo_id')
                    ->orWhere('tribo_id', '<>', $table->getArguments()['tribeId'])))
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('id')->label('Cód.')->searchable()->sortable(),
                TextColumn::make('nome')->label('Família')->searchable()->sortable(),
                TextColumn::make('tribo.cor')->label('Tribo atual')->placeholder('Sem tribo'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->searchPlaceholder('Buscar por família ou código')
            ->defaultSort('nome')
            ->emptyStateHeading('Nenhuma família disponível');
    }
}
