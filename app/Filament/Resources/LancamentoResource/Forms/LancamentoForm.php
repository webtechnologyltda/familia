<?php

namespace App\Filament\Resources\LancamentoResource\Forms;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Forms\Components\MoneyInput;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Resources\LancamentoResource\LinkedRegistrations;
use App\Filament\Resources\LancamentoResource\Pages\EditLancamento;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Support\Financeiro\BRL;
use App\Support\Financeiro\CategoryBadge;
use App\Support\Financeiro\RegistrationPricing;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\FontWeight;
use Livewire\Component;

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
                            self::paymentSummary(),

                            TextInput::make('nome')
                                ->label('Descrição do lançamento')
                                ->required(),

                            MoneyInput::make('valor')
                                ->label('Valor total')
                                ->hidden(fn (Get $get, ?Lancamento $record): bool => filled($get('items')) && ! self::canAdjustRegistrationCharge($record))
                                ->helperText(fn (Get $get, ?Lancamento $record): ?string => filled($get('items')) && self::canAdjustRegistrationCharge($record)
                                    ? 'A soma dos itens deve corresponder a este valor.' : null)
                                ->disabled(self::chargeDetailsLocked(...))
                                ->centsBetween(0, 2147483647)
                                ->required(),

                            ToggleButtons::make('tipo')
                                ->label('Tipo de Lançamento')
                                ->options(TipoLacamento::class)->live()
                                ->inline()
                                ->disabled(self::paymentFieldsLocked(...))
                                ->required(),

                            DatePicker::make('data')
                                ->label('Data de Lançamento')
                                ->required()
                                ->format('Y-m-d')
                                ->displayFormat('d/m/Y')
                                ->disabled(self::chargeDetailsLocked(...))
                                ->default(Carbon::now()->format('Y-m-d')),

                            EnumSelectOptions::apply(Select::make('status'), [
                                StatusLacamento::Pendente,
                                StatusLacamento::Pago,
                                StatusLacamento::Cancelado,
                            ])
                                ->label('Status')
                                ->disabled(self::paymentFieldsLocked(...))
                                ->helperText(fn (?Lancamento $record): ?string => self::canAdjustRegistrationCharge($record)
                                    ? 'A situação acompanha a ficha da inscrição e os recebimentos.' : null)
                                ->default(StatusLacamento::Pendente->value)
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    $paid = StatusLacamento::Pago;
                                    $unpaid = FormaPagamento::NaoPago;
                                    if (in_array($state, [$paid, $paid->value, (string) $paid->value], true)
                                        && in_array($get('forma_pagamento'), [$unpaid, $unpaid->value, (string) $unpaid->value], true)) {
                                        $set('forma_pagamento', null);
                                    }
                                })
                                ->searchable()
                                ->hidden(self::hasRecordedPayments(...))
                                ->required(),

                            EnumSelectOptions::apply(Select::make('forma_pagamento'), FormaPagamento::class)
                                ->live()
                                ->label('Forma de pagamento')
                                ->searchable()
                                ->disabled(self::paymentFieldsLocked(...))
                                ->default(FormaPagamento::NaoPago->value)
                                ->required(),

                            TextInput::make('quantidade_parcelas_cartao')->label('Parcelas no cartão')->integer()->minValue(1)->default(1)
                                ->visible(fn (Get $get) => in_array($get('forma_pagamento'), [3, '3', FormaPagamento::Cartao], true))
                                ->disabled(self::paymentFieldsLocked(...))->required(),

                            self::categoryField('tipo')->hidden(fn (Get $get) => filled($get('items')))
                                ->disabled(self::chargeDetailsLocked(...)),
                            TextInput::make('comprador')
                                ->label('Comprador')
                                ->visible(fn (Get $get): bool => in_array($get('tipo'), [
                                    TipoLacamento::Despesa,
                                    TipoLacamento::Despesa->value,
                                    (string) TipoLacamento::Despesa->value,
                                ], true)),

                            Textarea::make('descricao')
                                ->label('Observação')->maxLength(255)->columnSpanFull(),

                            self::itemsField(),
                            self::itemsTotal(),
                        ]),

                    Group::make([
                        View::make('filament.resources.lancamento-resource.partials.registration-cards')
                            ->visible(fn (Component $livewire): bool => $livewire instanceof EditLancamento
                                && $livewire->linkedRegistrations !== [])
                            ->viewData(fn (EditLancamento $livewire): array => [
                                'registrations' => $livewire->linkedRegistrations,
                                'openInNewTab' => true,
                            ]),
                        Section::make('Comprovantes')
                            ->icon('heroicon-o-document-text')
                            ->description('Anexe os comprovantes de pagamento.')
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
                    ])->columnSpan(1),
                ]),
        ];
    }

    private static function paymentSummary(): Grid
    {
        return Grid::make(['default' => 2, 'sm' => 3])
            ->visibleOn('edit')
            ->columnSpanFull()
            ->schema([
                TextEntry::make('settlement_status')
                    ->label('Situação registrada')
                    ->state(fn (Lancamento $record) => $record->settlementStatus())
                    ->badge()
                    ->placeholder('Não informada'),
                TextEntry::make('paid_amount')
                    ->label('Já pago')
                    ->state(fn (Lancamento $record): int => $record->paidAmount())
                    ->money('BRL', divideBy: 100, locale: 'pt_BR'),
                TextEntry::make('outstanding_amount')
                    ->label('Saldo em aberto')
                    ->state(fn (Lancamento $record): int => $record->outstandingAmount())
                    ->money('BRL', divideBy: 100, locale: 'pt_BR')
                    ->weight(FontWeight::Bold),
            ]);
    }

    private static function itemsField(): Repeater
    {
        return Repeater::make('items')->label('Itens do lançamento')
            ->disabled(self::chargeDetailsLocked(...))
            ->defaultItems(1)
            ->live(onBlur: true)->columnSpanFull()->columns(3)
            ->addActionLabel('Adicionar item')
            ->schema([
                TextInput::make('nome')->label('Item')->maxLength(255)->required(),
                self::categoryField('../../tipo', item: true)
                    ->default(fn (?Lancamento $record): ?int => $record?->categoria_lancamento_id),
                MoneyInput::make('valor')->label('Valor do item')->centsBetween(1, 2147483647)->required(),
                self::registrationField(),
                self::teamRateField(),
            ]);
    }

    private static function itemsTotal(): Text
    {
        return Text::make(fn (Get $get) => 'Total dos itens: R$ '.BRL::format(collect($get('items'))->sum(fn ($item) => BRL::parse($item['valor'] ?? null) ?? 0)))
            ->visible(fn (Get $get) => filled($get('items')))->columnSpanFull();
    }

    private static function chargeDetailsLocked(?Lancamento $record): bool
    {
        return $record?->hasLockedFinancialDetails() ?? false;
    }

    private static function canAdjustRegistrationCharge(?Lancamento $record): bool
    {
        return $record?->registration_id !== null && ! self::chargeDetailsLocked($record);
    }

    private static function paymentFieldsLocked(?Lancamento $record): bool
    {
        return ($record?->isLinkedCharge() ?? false) || self::chargeDetailsLocked($record);
    }

    private static function hasRecordedPayments(?Lancamento $record): bool
    {
        return $record && ($record->isPaymentFragment() || $record->hasPartialPayments());
    }

    private static function registrationField(): Select
    {
        return Select::make('campista_id')
            ->label('Inscrição vinculada')
            ->default(fn (?Lancamento $record): ?int => $record?->registration_type === (new Campista)->getMorphClass()
                ? $record->registration_id
                : null)
            ->placeholder('Selecione uma inscrição')
            ->searchable()
            ->allowHtml()
            ->searchPrompt('Busque pelo sobrenome da família ou pelo código da inscrição')
            ->getSearchResultsUsing(function (string $search): array {
                $search = trim($search);
                $code = ltrim($search, '#');

                return Campista::query()
                    ->whereLike('nome', '%'.$search.'%')
                    ->when(ctype_digit($code), fn ($query) => $query->orWhere('id', $code))
                    ->orderBy('nome')->orderBy('id')
                    ->limit(50)->get(['id', 'nome', 'avatar_url'])
                    ->mapWithKeys(fn (Campista $registration) => [$registration->id => self::registrationLabel($registration)])
                    ->all();
            })
            ->getOptionLabelUsing(function ($value): ?string {
                if ((! is_string($value) && ! is_int($value)) || ! ctype_digit((string) $value)) {
                    return null;
                }

                $registration = Campista::query()->whereKey($value)->first(['id', 'nome', 'avatar_url']);

                return $registration ? self::registrationLabel($registration) : null;
            })
            ->exists(Campista::class, 'id')
            ->live()
            ->afterStateUpdated(function ($state, $old, Get $get, Set $set): void {
                $value = $get('valor');
                if (filled($value) && (blank($old) || BRL::parse($value) !== self::familyDefault($old))) {
                    return;
                }

                $price = self::familyDefault($state);
                $set('valor', $price !== null ? BRL::format($price) : null);
            })
            ->visible(fn (Get $get): bool => filled($get('categoria_lancamento_id'))
                && (int) $get('categoria_lancamento_id') === CategoriaLancamento::registrationCategoryId())
            ->columnSpanFull();
    }

    private static function teamRateField(): Select
    {
        return Select::make('tarifa_equipe')
            ->label('Tarifa por integrante')
            ->options(['interna' => 'Equipe interna', 'externa' => 'Equipe externa'])
            ->placeholder('Selecione o tipo de equipe')
            ->visible(fn (Get $get): bool => filled($get('categoria_lancamento_id'))
                && CategoriaLancamento::whereKey($get('categoria_lancamento_id'))
                    ->where('system_key', CategoriaLancamento::SYSTEM_CATEGORY_CONTRIBUICAO_EQUIPE_TRABALHO)
                    ->exists())
            ->dehydrated(false)
            ->live()
            ->afterStateUpdated(function ($state, Set $set): void {
                $set('valor', in_array($state, ['interna', 'externa'], true)
                    ? BRL::format(app(RegistrationPricing::class)->teamMemberPrice($state === 'externa'))
                    : null);
            })
            ->columnSpanFull();
    }

    private static function registrationLabel(Campista $registration): string
    {
        return view('filament.resources.lancamento-resource.partials.registration-option', [
            'registration' => $registration,
            'photo' => LinkedRegistrations::photoUrl($registration) ?? asset('img/familia-padrao.svg'),
        ])->render();
    }

    private static function familyDefault(mixed $state): ?int
    {
        $id = filter_var($state, FILTER_VALIDATE_INT);
        $family = $id > 0 ? Campista::find($id) : null;
        $members = $family?->form_data['familiares'] ?? [];

        return $members === [] ? null : app(RegistrationPricing::class)->familyTotal($members);
    }

    private static function categoryField(string $typePath, bool $item = false): Select
    {
        return Select::make('categoria_lancamento_id')->label('Categoria')->allowHtml()->searchable()->preload()->live()
            ->options(function (Get $get, ?Lancamento $record) use ($typePath): array {
                $type = $get($typePath) ?? $record?->tipo?->value;

                return CategoryBadge::options(CategoriaLancamento::query()
                    ->where(fn ($query) => $query->where('ativo', true)
                        ->when(filled($type), fn ($query) => $query->where('tipo', $type)))
                    ->orWhere('id', $get('categoria_lancamento_id')));
            })
            ->exists('categorias_lancamento', 'id')
            ->afterStateUpdated(function ($state, Get $get, Set $set) use ($item): void {
                $id = filter_var($state, FILTER_VALIDATE_INT);
                $category = $id > 0 ? CategoriaLancamento::find($id) : null;

                if ($item && $category?->system_key !== CategoriaLancamento::SYSTEM_CATEGORY_INSCRICAO) {
                    $set('campista_id', null);
                }

                if ($item && $category?->system_key !== CategoriaLancamento::SYSTEM_CATEGORY_CONTRIBUICAO_EQUIPE_TRABALHO) {
                    $set('tarifa_equipe', null);
                }

                if (blank($get('valor')) && $category && ! $category->isSystemDefault() && $category->valor_padrao > 0) {
                    $set('valor', BRL::format($category->valor_padrao));
                }
            });
    }
}
