<?php

namespace App\Filament\Resources\LancamentoResource\Forms;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use App\Support\Financeiro\BRL;
use App\Filament\Forms\Components\MoneyInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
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
                ->columnSpanFull()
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

                            MoneyInput::make('valor')
                                ->label('Valor')->hidden(fn (Get $get) => filled($get('items')))
                                ->centsBetween(0, 2147483647)
                                ->required(),

                            ToggleButtons::make('tipo')
                                ->label('Tipo de Lançamento')
                                ->options(TipoLacamento::class)->live()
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

                            self::categoryField('tipo')->hidden(fn (Get $get) => filled($get('items'))),
                            TextInput::make('comprador')
                                ->label('Comprador'),

                            Textarea::make('descricao')
                                ->label('Descrição')->maxLength(255)->columnSpanFull(),

                            Repeater::make('items')->label('Itens do lançamento')
                                ->visible(fn (?Lancamento $record) => ! $record?->isLinkedCharge())
                                ->defaultItems(0)->live(onBlur: true)->columnSpanFull()->columns(3)
                                ->addActionLabel('Detalhar por item')
                                ->schema([
                                    TextInput::make('nome')->label('Item')->maxLength(255)->required(),
                                    self::categoryField('../../tipo'),
                                    MoneyInput::make('valor')->label('Valor do item')->centsBetween(1, 2147483647)->required(),
                                ]),
                            Text::make(fn (Get $get) => 'Total dos itens: R$ '.BRL::format(collect($get('items'))->sum(fn ($item) => BRL::parse($item['valor'] ?? null) ?? 0)))
                                ->visible(fn (Get $get) => filled($get('items')))->columnSpanFull(),
                        ]),

                    Section::make('Comprovantes')
                        ->icon('heroicon-o-document-text')
                        ->description('Anexe os comprovantes de pagamento.')
                        ->columnSpan(1)
                        ->schema([
                            FileUpload::make('comprovante')->directory('financeiro/comprovantes')->preventFilePathTampering()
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

    private static function categoryField(string $typePath): Select
    {
        return Select::make('categoria_lancamento_id')->label('Categoria')->searchable()->preload()->live()
            ->options(function (Get $get) use ($typePath) {
                $type = $get($typePath);

                return CategoriaLancamento::query()
                    ->where(fn ($query) => $query->where('ativo', true)
                        ->when(filled($type), fn ($query) => $query->where('tipo', $type)))
                    ->orWhere('id', $get('categoria_lancamento_id'))
                    ->orderBy('nome')->pluck('nome', 'id');
            })
            ->exists('categorias_lancamento', 'id')
            ->afterStateUpdated(function ($state, Get $get, \Filament\Schemas\Components\Utilities\Set $set) {
                if (blank($get('valor')) && $state) {
                    $default = CategoriaLancamento::whereKey($state)->value('valor_padrao');
                    if ($default > 0) {
                        $set('valor', BRL::format($default));
                    }
                }
            });
    }
}
