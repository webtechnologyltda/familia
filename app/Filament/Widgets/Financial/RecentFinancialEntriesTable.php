<?php

namespace App\Filament\Widgets\Financial;

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use App\Models\Lancamento;
use App\Support\Financeiro\CategoryBadge;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentFinancialEntriesTable extends TableWidget
{
    use UsesFinancialDashboardData;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 8;

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading('Lançamentos recentes')
            ->description('Lista curta seguindo os filtros globais do dashboard financeiro.')
            ->query(
                $this->financialQuery()
                    ->limit(8)
            )
            ->paginated(false)
            ->defaultSort('data', 'desc')
            ->actions([
                EditAction::make()
                    ->visible(fn (Lancamento $record): bool => auth()->user()->can('update', $record))
                    ->iconButton()
                    ->tooltip('Editar lançamento')
                    ->url(fn (Lancamento $record): string => route('filament.admin.resources.lancamentos.edit', $record)),
            ])
            ->columns([
                TextColumn::make('data')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('nome')
                    ->label('Descrição do lançamento')
                    ->searchable()
                    ->wrap(),
                IconColumn::make('tipo')
                    ->label('Tipo')
                    ->tooltip(fn (?TipoLacamento $state): ?string => $state?->getLabel())
                    ->alignCenter(),
                TextColumn::make('categorias')->state(fn (Lancamento $record) => CategoryBadge::forEntry($record, showName: false))
                    ->label('Categoria')
                    ->alignCenter()
                    ->html(),
                IconColumn::make('status')->state(fn (Lancamento $record) => $record->settlementStatus())
                    ->label('Status')
                    ->tooltip(fn (StatusLacamento $state): ?string => $state->getLabel())
                    ->alignCenter(),
                TextColumn::make('forma_pagamento')->state(fn (Lancamento $record) => $record->paymentMethodLabel())
                    ->label('Pagamento')
                    ->badge()
                    ->placeholder('Não informada')
                    ->tooltip(function (Lancamento $record): ?string {
                        if ($record->forma_pagamento !== FormaPagamento::Cartao) {
                            return null;
                        }

                        $installments = max(1, (int) $record->quantidade_parcelas_cartao);

                        return $installments === 1
                            ? 'Pagamento no cartão em 1 parcela.'
                            : "Pagamento no cartão em {$installments} parcelas.";
                    }),
                TextColumn::make('total')->state(fn (Lancamento $record): int => $record->totalAmount())
                    ->label('Valor total')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state, Lancamento $record): string => $this->money(
                        $record->tipo === TipoLacamento::Despesa ? -$state : $state,
                    )),
                TextColumn::make('paid')->state(fn (Lancamento $record): int => $record->paidAmount())
                    ->label('Já pago')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => $this->money($state)),
                TextColumn::make('outstanding')->state(fn (Lancamento $record): int => $record->outstandingAmount())
                    ->label('Em aberto')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => $this->money($state)),
            ]);
    }
}
