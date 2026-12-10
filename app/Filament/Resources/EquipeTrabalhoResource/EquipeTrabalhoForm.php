<?php

namespace App\Filament\Resources\EquipeTrabalhoResource;

use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Forms\FamilyRegistrationForm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;

abstract class EquipeTrabalhoForm
{
    public static function getFormUpdate(): array
    {
        return [
            ...self::getFormInformacaoInscricao(),
            Select::make('grupo_equipe_trabalho_id')->relationship('grupoEquipeTrabalho', 'nome')->label('Grupo da equipe')->searchable()->preload(),
            ...FamilyRegistrationForm::fields(),
        ];
    }

    public static function getFormInformacaoInscricao(): array
    {
        return [
            Section::make('Informação da Inscrição')
                ->icon('heroicon-o-information-circle')
                ->columns([
                    'sm' => 2,
                ])
                ->columnSpan([
                    'default' => 1,
                    'lg' => 2,
                ])
                ->schema([
                    EnumSelectOptions::apply(Select::make('status'), StatusInscricaoEquipeTrabalho::class)
                        ->columnSpan([
                            'default' => 1,
                        ])
                        ->searchable()
                        ->label('Status da Inscrição')
                        ->live()
                        ->preload()
                        ->default(StatusInscricaoEquipeTrabalho::Pendente),

                    Textarea::make('descricao')
                        ->label('Observações')
                        ->rows(3)
                        ->placeholder('Observações sobre a inscricão.')
                        ->columnSpan([
                            'default' => 1,
                        ]),
                ]),
        ];
    }
}
