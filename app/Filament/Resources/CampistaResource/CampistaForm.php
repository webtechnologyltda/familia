<?php

namespace App\Filament\Resources\CampistaResource;

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Filament\Forms\FamilyRegistrationForm;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

abstract class CampistaForm
{
    public static function getFormResource(): array
    {
        return [
            ...self::getFormInformacaoInscricao(),
            ...FamilyRegistrationForm::fields(),
        ];
    }

    public static function getFormInformacaoInscricao(): array
    {
        return [
            Grid::make([
                'default' => 1,
                'lg' => 3,
            ])
                ->schema([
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
                            Select::make('status')
                                ->columnSpan([
                                    'default' => 1,
                                ])
                                ->searchable()
                                ->label('Status da Inscrição')
                                ->live()
                                ->default(StatusInscricao::Pendente->value)
                                ->preload()
                                ->afterStateUpdated(fn (Set $set) => $set('dia_pagamento', Carbon::now()->format('Y-m-d')))
                                ->options(StatusInscricao::class),

                            Select::make('forma_pagamento')
                                ->columnSpan([
                                    'default' => 1,
                                ])
                                ->searchable()
                                ->preload()
                                ->visible(fn (Get $get) => $get('status') == StatusInscricao::Pago->value)
                                ->required(fn (Get $get) => $get('status') == StatusInscricao::Pago->value)
                                ->options(FormaPagamento::class),

                            DatePicker::make('dia_pagamento')
                                ->label('Data de Pagamento')
                                ->default(Carbon::now()->format('Y-m-d'))
                                ->columnSpan([
                                    'default' => 1,
                                ]),

                            Select::make('tribo_id')->label('Tribo')->relationship('tribo', 'cor'),

                            Textarea::make('observacoes')
                                ->label('Observações')
                                ->rows(3)
                                ->placeholder('Observações sobre a inscricão.')
                                ->columnSpan([
                                    'default' => 1,
                                ]),
                            Hidden::make('space_forma_pagamento')
                                ->columnSpan([
                                    'default' => 1,
                                ])
                                ->hidden(fn (Get $get) => $get('status') == StatusInscricao::Pago->value),
                        ]),

                    Section::make('Comprovantes')
                        ->icon('heroicon-o-document-text')
                        ->description('Anexe os comprovantes de pagamento.')
                        ->columnSpan(1)
                        ->schema([
                            TextInput::make('form_data.comprovante_nome')
                                ->label('Nome Comprovante'),
                            FileUpload::make('form_data.comprovante')
                                ->placeholder('Tamanho max.: 2MB')
                                ->hint('Tamanho máximo: 2MB')
                                ->label('Documento')
                                ->downloadable()
                                ->openable()
                                ->multiple()
                                ->maxSize(2048)
                                ->uploadingMessage('Carregando...')
                                ->acceptedFileTypes(['application/pdf', 'image/*'])
                                ->previewable(true)
                                ->columnSpan(2),
                        ]),

                ]),
        ];
    }
}
