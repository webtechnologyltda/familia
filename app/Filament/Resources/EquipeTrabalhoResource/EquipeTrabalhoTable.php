<?php

namespace App\Filament\Resources\EquipeTrabalhoResource;

use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;

abstract class EquipeTrabalhoTable
{
    public static function getColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('Cód.')
                ->sortable()
                ->searchable(),

            ImageColumn::make('avatar_url')
                ->disk('public')
                ->square()
                ->alignCenter()
                ->size(60)
                ->grow(false)
                ->extraImgAttributes(['class' => 'rounded-xl'])
                ->label('Foto'),

            TextColumn::make('nome')->label('Sobrenome da família')->searchable()->sortable(),
            TextColumn::make('integrantes')->state(fn ($record) => count($record->form_data['familiares'] ?? [])),
            TextColumn::make('form_data.telefone_contato')->label('Telefone'),
            TextColumn::make('form_data.cidade')->label('Cidade'),
            TextColumn::make('status')->badge(),
            TextColumn::make('grupoEquipeTrabalho.nome')->label('Grupo'),
        ];
    }
}
