<?php

namespace App\Filament\Widgets\Financial;

use App\Enums\FormaPagamento;
use App\Enums\TipoLacamento;
use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use App\Models\Lancamento;
use Filament\Actions\EditAction;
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
                    ->label('Lançamento')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->alignCenter(),
                TextColumn::make('categorias')->state(fn (Lancamento $record) => $record->categoryNames())
                    ->label('Categoria')
                    ->placeholder('Sem categoria')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->alignCenter(),
                TextColumn::make('forma_pagamento')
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
                TextColumn::make('valor')
                    ->label('Valor')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state, Lancamento $record): string => $this->money(
                        $record->tipo === TipoLacamento::Despesa ? -abs($state) : abs($state),
                    )),
            ]);
    }
}
