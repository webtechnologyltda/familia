<?php

namespace App\Filament\Pages;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use App\Enums\CardReconciliationMode;
use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\LiberacaoInscricoesStatusEnum;
use App\Enums\RootRegistrationRedirectEnum;
use App\Settings\GeneralSettings;
use App\Support\RegistrationAccessGuard;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class GeneralSettingsPage extends Page
{
    protected string $view = 'filament.pages.general-settings';

    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('page_GeneralSettingsPage') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(app(GeneralSettings::class)->toArray());
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        app(GeneralSettings::class)->fill($this->form->getState())->save();
        Notification::make()->success()->title('Configurações salvas')->send();
    }

    protected static ?string $title = 'Configurações Gerais';

    protected static ?int $navigationSort = 99;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Configurações';

    protected static string $settings = GeneralSettings::class;

    public function form(Schema $form): Schema
    {
        return $form->statePath('data')
            ->schema([
                Grid::make()
                    ->columns(12)
                    ->schema([
                        Section::make('Contato do Atendente')
                            ->schema([
                                TextInput::make('telefone_atendente')
                                    ->required(),
                            ])
                            ->columnSpan([
                                'default' => 'full',
                                'md' => '6',
                                'lg' => '3',
                            ])
                            ->icon('heroicon-o-phone'),

                        Section::make('Acesso às inscrições')->schema([
                            Select::make('redirecionamento_pagina_inicial_inscricoes')->label('Página inicial')->options(RootRegistrationRedirectEnum::configurationOptions())->required(),
                            Toggle::make('exigir_link_acesso_inscricoes_campistas')->label('Exigir link de acesso para famílias'),
                            Placeholder::make('url_familias')->label('Link de acesso para famílias')->content(fn () => app(RegistrationAccessGuard::class)->accessUrl('campistas')),
                            Toggle::make('exigir_link_acesso_inscricoes_equipe_trabalho')->label('Exigir link de acesso para equipe'),
                            Placeholder::make('url_equipe')->label('Link de acesso para equipe')->content(fn () => app(RegistrationAccessGuard::class)->accessUrl('equipe_trabalho')),
                        ])->columnSpanFull(),
                        Section::make('Valores por integrante')->schema(array_map(
                            fn ($key, $label) => TextInput::make($key)->label($label)->prefix('R$')->numeric()->minValue(0)->step(0.01)->required()
                                ->formatStateUsing(fn ($state) => $state / 100)
                                ->dehydrateStateUsing(fn ($state) => (int) round($state * 100)),
                            ['valor_acampamento', 'valor_equipe_interna', 'valor_equipe_externa'],
                            ['Família', 'Equipe interna', 'Equipe externa'],
                        ))->columns(3)->columnSpanFull(),
                        Section::make('Recebimentos de cartão')->schema([
                            TextInput::make('cartao_maximo_parcelas')->label('Máximo de parcelas')->integer()->minValue(1)->maxValue(36)->required(),
                            Select::make('cartao_regra_recebimento')->label('Regra de repasse')->options(CardReceiptRule::class)->required(),
                            Select::make('cartao_contagem_dias')->label('Contagem de dias')->options(CardDayCountingMode::class)->required(),
                            Select::make('cartao_modo_conciliacao')->label('Conciliação')->options(CardReconciliationMode::class)->required(),
                            TextInput::make('cartao_primeiro_repasse_dias')->label('Dias até o primeiro repasse')->integer()->minValue(0)->required(),
                            TextInput::make('cartao_intervalo_repasses_dias')->label('Dias entre repasses')->integer()->minValue(1)->required(),
                        ])->columns(2)->columnSpanFull(),
                        Section::make('Controle de Vagas')
                            ->schema([
                                TextInput::make('qtd_max_vagas')->label('Limite de participantes')->integer()->minValue(0),
                                Select::make('liberacao_inscricoes_equipe_trabalho_status')
                                    ->label('Status das Inscrições Equipe de Trabalho')
                                    ->options(LiberacaoInscricoesEquipeTrabalhoStatusEnum::class)
                                    ->native(false)
                                    ->selectablePlaceholder(false)
                                    ->live()
                                    ->columnSpan([
                                        'default' => 'full',
                                        'md' => '6',
                                        'lg' => '4',
                                    ]),

                                Select::make('liberacao_inscricoes_status')
                                    ->label('Status das Inscrições Campistas')
                                    ->options(LiberacaoInscricoesStatusEnum::class)
                                    ->native(false)
                                    ->selectablePlaceholder(false)
                                    ->live()
                                    ->columnSpan([
                                        'default' => 'full',
                                        'md' => '6',
                                        'lg' => '4',
                                    ]),

                                RichEditor::make('liberacao_inscricoes_bloco')
                                    ->label('Conteúdo bloco de inscrições dos campistas')
                                    ->hint('O conteúdo do bloco de inscrições aparece quando o status das inscrições estiver
                                        diferente de '.LiberacaoInscricoesStatusEnum::LIBERADO->getLabel())
                                    ->hintIcon('heroicon-o-information-circle')
                                    ->hintColor('warning')

                                    ->columnSpanFull()

                                    ->required(fn (Get $get) => ! in_array($get('liberacao_inscricoes_status'), [0, '0', LiberacaoInscricoesStatusEnum::LIBERADO], true)),
                            ])
                            ->columnSpan([
                                'default' => 'full',
                                'md' => '6',
                                'lg' => '9',
                            ])
                            ->columns(12)
                            ->icon('heroicon-o-document-text'),
                    ]),
            ]);
    }
}
