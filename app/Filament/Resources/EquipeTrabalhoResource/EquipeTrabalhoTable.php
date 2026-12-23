<?php

namespace App\Filament\Resources\EquipeTrabalhoResource;

use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Tables\Columns\RegistrationPhonesColumn;
use Filament\Tables\Columns\IconColumn;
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
                ->defaultImageUrl(asset(EquipeTrabalhoResource::DEFAULT_AVATAR))
                ->extraCellAttributes(['class' => 'mobile-list-photo'])
                ->square()
                ->alignCenter()
                ->size(60)
                ->grow(false)
                ->extraImgAttributes(['class' => 'rounded-xl'])
                ->label('Foto'),

            TextColumn::make('nome')->label('Sobrenome da família')->searchable()->sortable()
                ->extraCellAttributes(['class' => 'mobile-list-title']),
            TextColumn::make('integrantes')->state(fn ($record) => count($record->form_data['familiares'] ?? [])),
            RegistrationPhonesColumn::make('telefones'),
            TextColumn::make('form_data.formacoes')->label('Formações'),
            TextColumn::make('form_data.vivencia')->label('Vivência'),
            TextColumn::make('form_data.funcoes_desejadas')->label('Funções desejadas')->listWithLineBreaks()->wrap(),
            TextColumn::make('form_data.cidade')->label('Cidade')->toggleable(isToggledHiddenByDefault: true),
            IconColumn::make('status')
                ->alignCenter()
                ->tooltip(fn ($state) => $state?->getLabel()),
            TextColumn::make('grupoEquipeTrabalho.nome')->label('Grupo'),
        ];
    }
}
