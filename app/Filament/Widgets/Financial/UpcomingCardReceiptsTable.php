<?php

namespace App\Filament\Widgets\Financial;

use App\Enums\CardReceiptStatus;
use App\Filament\Pages\FinancialDashboard;
use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use App\Filament\Widgets\Financial\Concerns\UsesFinancialDashboardData;
use App\Models\RecebimentoCartao;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingCardReceiptsTable extends TableWidget
{
    use UsesFinancialDashboardData;

    public static function canView(): bool
    {
        return parent::canView() && FinancialDashboard::canAccess()
            && RecebimentoCartaoResource::canViewAny();
    }

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 7;

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading('Agenda detalhada dos repasses')
            ->description('O período global considera a data prevista do repasse.')
            ->query($this->cardReceivableData()->queryForFilters($this->pageFilters ?? []))
            ->defaultSort('previsto_em')
            ->paginated([10, 25])
            ->columns([
                TextColumn::make('previsto_em')
                    ->label('Previsto em')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (RecebimentoCartao $record): string => $record->status === CardReceiptStatus::Expected && $record->previsto_em->isBefore(today()) ? 'danger' : 'gray'),
                TextColumn::make('lancamento.nome')
                    ->label('Lançamento')
                    ->searchable()
                    ->lineClamp(1)
                    ->tooltip(fn (RecebimentoCartao $record): string => $record->lancamento->nome),
                TextColumn::make('numero_repasse')
                    ->label('Repasse')
                    ->formatStateUsing(fn (int $state, RecebimentoCartao $record): string => "{$state}/{$record->total_repasses}")
                    ->alignCenter(),
                TextColumn::make('modo_conciliacao')
                    ->label('Conciliação')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Situação')
                    ->badge(),
                TextColumn::make('valor')
                    ->label('Valor')
                    ->money('BRL', divideBy: 100)
                    ->alignEnd()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->visible(fn (RecebimentoCartao $record) => RecebimentoCartaoResource::canView($record))
                    ->tooltip('Visualizar repasse')
                    ->url(fn (RecebimentoCartao $record): string => RecebimentoCartaoResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
