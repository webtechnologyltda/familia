<?php

namespace App\Filament\Pages;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use App\Enums\CardReconciliationMode;
use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\LiberacaoInscricoesStatusEnum;
use App\Enums\RootRegistrationRedirectEnum;
use App\Filament\Actions\ImportTeamSpreadsheet;
use App\Filament\Forms\BrazilianPhoneInput;
use App\Filament\Forms\Components\MoneyInput;
use App\Filament\Forms\EnumSelectOptions;
use App\Models\Audit;
use App\Settings\GeneralSettings;
use App\Support\RegistrationAccessGuard;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Models\SettingsProperty;

class GeneralSettingsPage extends Page
{
    private const array PAYMENT_SETTINGS = [
        'dados_bancarios',
        'pix_copia_cola',
        'valor_acampamento_infantil',
        'idade_maxima_valor_infantil',
        'valor_acampamento',
        'valor_equipe_interna',
        'valor_equipe_externa',
        'cartao_maximo_parcelas',
        'cartao_regra_recebimento',
        'cartao_contagem_dias',
        'cartao_modo_conciliacao',
        'cartao_primeiro_repasse_dias',
        'cartao_intervalo_repasses_dias',
    ];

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

    protected function getHeaderActions(): array
    {
        return [
            ImportTeamSpreadsheet::make()
                ->visible(fn (): bool => ! app(GeneralSettings::class)->equipe_trabalho_habilitada)
                ->after(function (GeneralSettings $settings): void {
                    $this->data['equipe_trabalho_habilitada'] = $settings->equipe_trabalho_habilitada;
                    $this->data['liberacao_inscricoes_equipe_trabalho_status'] = $settings->liberacao_inscricoes_equipe_trabalho_status;
                }),
        ];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = $this->form->getState();
        if (! auth()->user()->canManagePayments()) {
            $values = Arr::except($values, self::PAYMENT_SETTINGS);
        }

        DB::transaction(function () use ($values): void {
            $settings = app(GeneralSettings::class);
            $before = json_decode($settings->toJson(), true, flags: JSON_THROW_ON_ERROR);
            $settings->fill($values)->save();
            $after = json_decode($settings->toJson(), true, flags: JSON_THROW_ON_ERROR);
            $changed = array_keys(array_filter($after, fn ($value, $key) => $value !== ($before[$key] ?? null), ARRAY_FILTER_USE_BOTH));
            if ($changed) {
                $subject = SettingsProperty::where('group', $settings::group())->where('name', $changed[0])->firstOrFail();
                Audit::recordEvent($subject, 'updated', Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });
        Notification::make()->success()->title('Configurações salvas')->send();
    }

    protected static ?string $title = 'Configurações Gerais';

    protected static ?int $navigationSort = 99;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|\UnitEnum|null $navigationGroup = 'Configurações';

    protected static string $settings = GeneralSettings::class;

    public function form(Schema $form): Schema
    {
        return $form->statePath('data')
            ->schema([
                Grid::make()
                    ->columns(12)
                    ->schema([
                        Section::make('Pagamento e atendimento no site')
                            ->description('Estas informações aparecem nas inscrições de famílias e da equipe de trabalho.')
                            ->schema([
                                BrazilianPhoneInput::make('telefone_atendente')->label('WhatsApp do atendente')
                                    ->required()->maxLength(25)
                                    ->regex('/^(?:\+?55[ .-]?)?\(?[1-9]\d\)?[ .-]?(?:\d[ .-]?)?\d{4}[ .-]?\d{4}$/')
                                    ->helperText('Informe o DDD e o número.'),
                                Textarea::make('dados_bancarios')->label('Dados da conta')
                                    ->disabled(fn () => ! auth()->user()->canManagePayments())
                                    ->helperText('Informe favorecido, instituição e dados para transferência.')
                                    ->rows(4)->maxLength(1000),
                                Textarea::make('pix_copia_cola')->label('Pix copia e cola')
                                    ->disabled(fn () => ! auth()->user()->canManagePayments())
                                    ->helperText('O site gera o QR Code a partir deste mesmo código.')
                                    ->rows(3)->maxLength(512)->columnSpanFull(),
                            ])->columns(2)->columnSpanFull(),

                        Section::make('Acesso às inscrições')->schema([
                            Toggle::make('equipe_trabalho_habilitada')
                                ->label('Habilitar equipe de trabalho')
                                ->helperText('Ativa as inscrições da equipe no site e a gestão de integrantes e grupos no painel.')
                                ->live(),
                            Select::make('redirecionamento_pagina_inicial_inscricoes')->label('Página inicial')
                                ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada'))->options(RootRegistrationRedirectEnum::configurationOptions())->required(),
                            Toggle::make('exigir_link_acesso_inscricoes_campistas')->label('Exigir link de acesso para famílias'),
                            Placeholder::make('url_familias')->label('Link de acesso para famílias')->content(fn () => app(RegistrationAccessGuard::class)->accessUrl('campistas')),
                            Toggle::make('exigir_link_acesso_inscricoes_equipe_trabalho')->label('Exigir link de acesso para equipe')
                                ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada')),
                            Placeholder::make('url_equipe')->label('Link de acesso para equipe')
                                ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada'))->content(fn () => app(RegistrationAccessGuard::class)->accessUrl('equipe_trabalho')),
                        ])->columnSpanFull(),
                        Section::make('Valores por integrante')
                            ->disabled(fn () => ! auth()->user()->canManagePayments())
                            ->schema([
                                TextInput::make('idade_maxima_valor_infantil')
                                    ->label('Idade máxima para a tarifa infantil')
                                    ->integer()->minValue(0)->maxValue(120)->required()->live(onBlur: true),
                                MoneyInput::make('valor_acampamento_infantil')
                                    ->label(fn (Get $get): string => 'Até '.(int) $get('idade_maxima_valor_infantil').' anos')
                                    ->centsBetween(0, 2147483647)->required(),
                                MoneyInput::make('valor_acampamento')
                                    ->label(fn (Get $get): string => 'A partir de '.((int) $get('idade_maxima_valor_infantil') + 1).' anos')
                                    ->centsBetween(0, 2147483647)->required(),
                                MoneyInput::make('valor_equipe_interna')
                                    ->label('Equipe interna')->centsBetween(0, 2147483647)->required()
                                    ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada')),
                                MoneyInput::make('valor_equipe_externa')
                                    ->label('Equipe externa')->centsBetween(0, 2147483647)->required()
                                    ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada')),
                            ])->columns(3)->columnSpanFull(),
                        Section::make('Recebimentos de cartão')
                            ->disabled(fn () => ! auth()->user()->canManagePayments())
                            ->schema([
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
                                EnumSelectOptions::apply(Select::make('liberacao_inscricoes_status'), LiberacaoInscricoesStatusEnum::class)
                                    ->label('Status das inscrições dos campistas')
                                    ->selectablePlaceholder(false)
                                    ->required(),
                                EnumSelectOptions::apply(Select::make('liberacao_inscricoes_equipe_trabalho_status'), LiberacaoInscricoesEquipeTrabalhoStatusEnum::class)
                                    ->label('Status das inscrições da equipe de trabalho')
                                    ->visible(fn (Get $get): bool => (bool) $get('equipe_trabalho_habilitada'))
                                    ->selectablePlaceholder(false),
                            ])
                            ->columnSpanFull()
                            ->columns(fn (Get $get): array => ['md' => $get('equipe_trabalho_habilitada') ? 3 : 2])
                            ->icon('heroicon-o-document-text'),
                    ]),
            ]);
    }
}
