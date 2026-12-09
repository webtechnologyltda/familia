<?php

namespace App\Filament\Resources\CampistaResource;

use App\Support\Tribes\TribeColor;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;

abstract class CampistaTable
{
    public static function getListTableColumns(): array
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
            SelectColumn::make('tribo_id')
                ->label('Tribo')
                ->default('')
                ->options(fn (): array => TribeColor::options())
                ->rememberOptions()
                ->native(false)
                ->allowOptionsHtml()
                ->placeholder('Sem tribo')
                ->authorize(fn ($record): bool => auth()->user()->can('update', $record) || auth()->user()->can('updateTribo_campista')),
            TextColumn::make('forma_pagamento')->label('Pagamento')->badge(),
            IconColumn::make('presenca')->label('Presença')->boolean(),
        ];
    }
}
