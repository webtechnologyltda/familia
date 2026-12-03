<?php

namespace App\Filament\Resources;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Actions\ExportFinancialEntries;
use App\Filament\Resources\LancamentoResource\Forms\LancamentoForm;
use App\Filament\Resources\LancamentoResource\Pages;
use App\Filament\Resources\LancamentoResource\Widgets\StatsFinanceiro;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items.categoria', 'categoria']))
            ->columns([
                TextColumn::make('id')
                    ->label('Código')
                    ->searchable(),

                TextColumn::make('nome')
                    ->label('Nome do Lançamento')
                    ->searchable(),

                TextColumn::make('categorias')->label('Categoria')->badge()
                    ->state(fn (Lancamento $record) => $record->categoryNames()),

                TextColumn::make('valor')
                    ->prefix(fn (Lancamento $record) => ($record->tipo == TipoLacamento::Despesa ? '-' : '').'R$ ')
                    ->label('Valor')
                    ->formatStateUsing(fn (int $state, Lancamento $record) => number_format($state / ($record->tipo == TipoLacamento::Despesa ? -100 : 100), 2, ',', '.'))
                    ->summarize(
                        Tables\Columns\Summarizers\Sum::make()
                            ->numeric()
                            ->label('Total')
                            ->money('BRL', locale: 'pt_BR', divideBy: 100)
                    )
                    ->sortable(),

                TextColumn::make('forma_pagamento')->label('Pagamento')->badge(),
                TextColumn::make('comprador')->label('Comprador')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lote_pagamento')->label('Lote do pagamento')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tipo')
                    ->badge()
                    ->alignCenter()
                    ->label('Lançamento'),

                TextColumn::make('status')
                    ->badge()
                    ->alignCenter()
                    ->label('Status'),

                TextColumn::make('data')
                    ->alignCenter()
                    ->label('Data lançamento')
                    ->dateTime('d/m/Y')
                    ->sortable(),

            ])
            ->groups([
                Tables\Grouping\Group::make('status')->collapsible(),
                Tables\Grouping\Group::make('tipo')->collapsible(),
                Tables\Grouping\Group::make('lote_pagamento')->label('Lote')->collapsible(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(StatusLacamento::class)->multiple(),
                SelectFilter::make('tipo')->options(TipoLacamento::class)->multiple(),
                SelectFilter::make('forma_pagamento')->label('Pagamento')->options(FormaPagamento::class)->multiple(),
                SelectFilter::make('categoria_lancamento_id')->label('Categoria')->options(fn () => CategoriaLancamento::orderBy('nome')->pluck('nome', 'id'))->multiple()->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($query, $values) => $query->withCategories($values))),
                Filter::make('cartao_revisao_pendente')->label('Cartão aguardando revisão')->query(fn (Builder $query) => $query->where('cartao_revisao_pendente', true)),
                Filter::make('inscricoes')->label('Vinculados a inscrições')
                    ->query(fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNotNull('registration_id')->orWhereNotNull('cobranca_de')->orWhereNotNull('estorno_de'))),
                Filter::make('periodo')->schema([
                    DatePicker::make('inicio')->label('A partir de'),
                    DatePicker::make('fim')->label('Até')->afterOrEqual('inicio'),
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
