<?php

namespace App\Filament\Resources;

use App\Actions\DeleteLancamento;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Actions\ExportFinancialEntries;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Resources\LancamentoResource\Forms\LancamentoForm;
use App\Filament\Resources\LancamentoResource\Pages;
use App\Filament\Resources\LancamentoResource\Widgets\StatsFinanceiro;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\CategoryBadge;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LancamentoResource extends Resource
{
    protected static ?string $model = Lancamento::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $label = 'Lançamento';

    protected static ?string $pluralLabel = 'Lançamentos';

    public static function form(Schema $form): Schema
    {
        return $form->schema(LancamentoForm::getFormSchema());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items.categoria', 'categoria', 'payments']))
            ->columns([
                TextColumn::make('id')
                    ->label('Código')
                    ->searchable(),

                TextColumn::make('nome')
                    ->label('Descrição do lançamento')
                    ->extraCellAttributes(['class' => 'mobile-list-title'])
                    ->searchable(),

                TextColumn::make('categorias')->label('Categoria')->html()
                    ->alignCenter()
                    ->state(fn (Lancamento $record) => CategoryBadge::forEntry($record, showName: false)),

                TextColumn::make('valor_total')->label('Valor total')
                    ->state(fn (Lancamento $record) => $record->totalAmount())
                    ->money('BRL', locale: 'pt_BR', divideBy: 100)->alignEnd(),
                TextColumn::make('valor_pago')->label('Já pago')
                    ->state(fn (Lancamento $record) => $record->paidAmount())
                    ->money('BRL', locale: 'pt_BR', divideBy: 100)->alignEnd(),
                TextColumn::make('saldo')->label('Saldo em aberto')
                    ->state(fn (Lancamento $record) => $record->outstandingAmount())
                    ->money('BRL', locale: 'pt_BR', divideBy: 100)->alignEnd(),

                TextColumn::make('forma_pagamento')->label('Forma de pagamento')
                    ->state(fn (Lancamento $record) => $record->paymentMethodLabel())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('comprador')->label('Comprador')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lote_pagamento')->label('Lote do pagamento')->searchable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('tipo')
                    ->tooltip(fn (?TipoLacamento $state): ?string => $state?->getLabel())
                    ->alignCenter()
                    ->label('Lançamento'),

                IconColumn::make('status')
                    ->state(fn (Lancamento $record) => $record->settlementStatus())
                    ->tooltip(fn (StatusLacamento $state): ?string => $state->getLabel())
                    ->alignCenter()
                    ->label('Status'),

                TextColumn::make('data')
                    ->alignCenter()
                    ->label('Data lançamento')
                    ->dateTime('d/m/Y')
                    ->sortable(),

            ])
            ->groups([
                Tables\Grouping\Group::make('status')->label('Situação contábil')->collapsible(),
                Tables\Grouping\Group::make('tipo')->collapsible(),
                Tables\Grouping\Group::make('lote_pagamento')->label('Lote')->collapsible(),
            ])
            ->defaultSort('id', 'desc')
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filtros')->extraAttributes([
                'class' => 'ledger-filters-toggle',
                'x-bind:aria-expanded' => 'areFiltersOpen.toString()',
            ]))
            ->filtersFormColumns(1)
            ->filtersFormSchema(fn (array $filters): array => [
                Group::make([
                    $filters['exibicao'],
                    $filters['status'],
                    $filters['tipo'],
                    $filters['forma_pagamento'],
                    $filters['categoria_lancamento_id'],
                ])->columns(['sm' => 2, 'lg' => 3, 'xl' => 5]),
                Group::make([
                    $filters['periodo'],
                    Group::make([
                        $filters['cartao_revisao_pendente'],
                        $filters['inscricoes'],
                    ])->columns(['xl' => 2])->extraAttributes(['class' => 'ledger-filter-flags']),
                ])->columns(['md' => 2]),
            ])
            ->filters([
                SelectFilter::make('exibicao')->label('Exibição')
                    ->options(['principais' => 'Lançamentos principais', 'parcelas' => 'Pagamentos vinculados'])
                    ->default('principais')->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data) => ($data['value'] ?? null) === 'parcelas'
                        ? $query->whereNotNull('cobranca_de')
                        : $query->whereNull('cobranca_de')),
                SelectFilter::make('status')->options(StatusLacamento::class)->multiple()
                    ->modifyFormFieldUsing(fn (Select $select) => EnumSelectOptions::apply($select, StatusLacamento::class))
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [],
                        fn (Builder $query, array $statuses) => $query->withSettlementStatuses($statuses))),
                SelectFilter::make('tipo')->options(TipoLacamento::class)->multiple()
                    ->modifyFormFieldUsing(fn (Select $select) => EnumSelectOptions::apply($select, TipoLacamento::class)),
                SelectFilter::make('forma_pagamento')->label('Pagamento')->options(FormaPagamento::class)->multiple()
                    ->modifyFormFieldUsing(fn (Select $select) => EnumSelectOptions::apply($select, FormaPagamento::class))
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [],
                        fn (Builder $query, array $methods) => $query->where(fn (Builder $query) => $query
                            ->whereIn('forma_pagamento', $methods)
                            ->orWhereHas('payments', fn (Builder $payments) => $payments->whereIn('forma_pagamento', $methods))))),
                SelectFilter::make('categoria_lancamento_id')->label('Categoria')->options(fn () => CategoriaLancamento::orderBy('nome')->pluck('nome', 'id'))->multiple()->searchable()
                    ->modifyFormFieldUsing(fn (Select $select) => $select->allowHtml()
                        ->options(fn () => CategoryBadge::options(CategoriaLancamento::query())))
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($query, $values) => $query->withCategories($values))),
                Filter::make('cartao_revisao_pendente')->label('Cartão aguardando revisão')->query(fn (Builder $query) => $query->where('cartao_revisao_pendente', true)),
                Filter::make('inscricoes')->label('Vinculados a inscrições')
                    ->query(fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNotNull('registration_id')
                        ->orWhereHas('items', fn (Builder $items) => $items->whereNotNull('campista_id'))
                        ->orWhereIn('cobranca_de', Lancamento::query()->whereNotNull('registration_id')->select('id'))
                        ->orWhereNotNull('estorno_de'))),
                Filter::make('periodo')->columns(['sm' => 2])->schema([
                    DatePicker::make('inicio')->label('Data inicial'),
                    DatePicker::make('fim')->label('Data final')->afterOrEqual('inicio'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['inicio'] ?? null, fn (Builder $query, $date) => $query->whereDate('data', '>=', $date))
                    ->when($data['fim'] ?? null, fn (Builder $query, $date) => $query->whereDate('data', '<=', $date))),
            ])
            ->actions([
                Action::make('revisarCartao')->label('Revisar cartão')
                    ->icon('heroicon-o-credit-card')
                    ->visible(fn (Lancamento $record) => $record->cartao_revisao_pendente && $record->forma_pagamento === FormaPagamento::Cartao)
                    ->authorize(fn (Lancamento $record) => auth()->user()->can('update', $record) && auth()->user()->can('reconcile_recebimento_cartao'))
                    ->schema([
                        DatePicker::make('data')->label('Data original da venda')->required(),
                        TextInput::make('parcelas')->label('Número de parcelas')->integer()->minValue(1)
                            ->maxValue(fn () => app(GeneralSettings::class)->cartao_maximo_parcelas)->required(),
                    ])->fillForm(fn (Lancamento $record) => ['data' => $record->data, 'parcelas' => $record->quantidade_parcelas_cartao ?: 1])
                    ->databaseTransaction()
                    ->action(function (Lancamento $record, array $data) {
                        $record = Lancamento::lockForUpdate()->findOrFail($record->id);
                        if (! $record->cartao_revisao_pendente || $record->forma_pagamento !== FormaPagamento::Cartao) {
                            return;
                        }
                        $record->forceFill([
                            'data' => $data['data'], 'quantidade_parcelas_cartao' => $data['parcelas'],
                            'cartao_revisao_pendente' => false, 'cartao_revisado_em' => now(), 'cartao_revisado_por' => auth()->id(),
                        ])->save();
                        Notification::make()->success()->title('Regra de cartão aplicada')->send();
                    }),
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
            ])
            ->bulkActions([
                ExportFinancialEntries::make(),
                DeleteBulkAction::make()
                    ->label('Excluir em lote')
                    ->modalHeading('Excluir lançamentos selecionados?')
                    ->modalSubmitActionLabel('Excluir definitivamente')
                    ->modalDescription('A exclusão é definitiva e inclui pagamentos, estornos, itens e repasses vinculados, mesmo que não estejam selecionados.')
                    ->failureNotificationTitle('Nenhum lançamento foi excluído')
                    ->fetchSelectedRecords(false)
                    ->using(function (DeleteBulkAction $action, Collection $records): void {
                        try {
                            DeleteLancamento::executeMany($records->all());
                        } catch (AuthorizationException) {
                            $action->reportCompleteBulkProcessingFailure('protected', 'Retire da seleção os lançamentos vinculados a inscrições, pagamentos ou estornos e tente novamente.');
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLancamentos::route('/'),
            'create' => Pages\CreateLancamento::route('/create'),
            'batch' => Pages\BatchLancamentos::route('/lote'),
            'view' => Pages\ViewLancamento::route('/{record}'),
            'edit' => Pages\EditLancamento::route('/{record}/edit'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            StatsFinanceiro::class,
        ];
    }
}
