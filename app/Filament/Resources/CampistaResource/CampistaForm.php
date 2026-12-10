<?php

namespace App\Filament\Resources\CampistaResource;

use App\Enums\StatusInscricao;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Models\Campista;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

abstract class CampistaForm
{
    public static function getFormResource(): array
    {
        return [
            Section::make('Inscrição')
                ->columnSpanFull()
                ->columns(2)
                ->schema(self::getFormInformacaoInscricao()),
            ...FamilyRegistrationForm::fields(collectSex: true),
        ];
    }

    public static function getFormInformacaoInscricao(): array
    {
        return [
            EnumSelectOptions::apply(Select::make('status'), [
                StatusInscricao::Pendente,
                StatusInscricao::Cancelado,
                StatusInscricao::Espera,
            ])
                ->label('Status da inscrição')
                ->default(StatusInscricao::Pendente->value)
                ->selectablePlaceholder(false)
                ->required()
                ->hidden(fn (?Campista $record): bool => $record?->status === StatusInscricao::Pago),
            Select::make('tribo_id')->label('Tribo')->relationship('tribo', 'cor'),
            Toggle::make('presenca')->label('Presença confirmada')
                ->visible(fn (?Campista $record): bool => $record?->status === StatusInscricao::Pago),
            Textarea::make('observacoes')
                ->label('Observações')
                ->rows(3)
                ->columnSpanFull(),
        ];
    }
}
