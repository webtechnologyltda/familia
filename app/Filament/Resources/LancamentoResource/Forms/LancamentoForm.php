<?php

namespace App\Filament\Resources\LancamentoResource\Forms;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

abstract class LancamentoForm
{
    public static function getFormSchema(): array
    {
        return [
            Grid::make([
                'default' => 1,
                'lg' => 3,
            ])
                ->schema([
                    Section::make('Lançamento')
                        ->description('Controle financeiro do acampamento')
                        ->columns([
                            'sm' => 2,
                        ])
                        ->columnSpan([
                            'default' => 1,
                            'lg' => 2,
                        ])
                        ->schema([

                            TextInput::make('nome')
                                ->label('Nome')
                                ->required(),

                            TextInput::make('valor')
                                ->label('Valor')
                                ->columns(1)
                                ->numeric()->minValue(0)->step(0.01)
                                ->formatStateUsing(fn ($state) => $state === null ? null : abs($state) / 100)
                                ->dehydrateStateUsing(fn ($state) => (int) round($state * 100))
                                ->prefix('R$')
                                ->required(),

                            ToggleButtons::make('tipo')
                                ->label('Tipo de Lançamento')
                                ->options(TipoLacamento::class)
                                ->inline()
                                ->required(),

                            DatePicker::make('data')
                                ->label('Data de Lançamento')
                                ->required()
                                ->format('Y-m-d')
                                ->displayFormat('d/m/Y')
                                ->default(Carbon::now()->format('Y-m-d')),

                            Select::make('status')
                                ->label('Status')
                                ->options(StatusLacamento::class)
                                ->searchable()
                                ->required(),

                            Select::make('forma_pagamento')->live()
                                ->label('Forma de Pagamento')
                                ->options(FormaPagamento::class)
                                ->searchable()
                                ->required(),

                            TextInput::make('quantidade_parcelas_cartao')->label('Parcelas no cartão')->integer()->minValue(1)->default(1)->visible(fn (Get $get) => in_array($get('forma_pagamento'), [3, '3', FormaPagamento::Cartao], true))->required(),

                            Select::make('categoria_lancamento_id')->label('Categoria')->relationship('categoria', 'nome')->searchable()->preload(),
                            TextInput::make('comprador')
                                ->label('Comprador'),

                            Textarea::make('descricao')
                                ->label('Descricão'),
                        ]),

                    Section::make('Comprovantes')
                        ->icon('heroicon-o-document-text')
                        ->description('Anexe os comprovantes de pagamento.')
                        ->columnSpan(1)
                        ->schema([
                            TextInput::make('form_data.comprovante_nome')
                                ->label('Nome Comprovante'),
                            FileUpload::make('comprovante')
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
