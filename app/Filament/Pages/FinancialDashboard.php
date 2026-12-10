<?php

namespace App\Filament\Pages;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Widgets\Financial\CardReceiptsForecastChart;
use App\Filament\Widgets\Financial\CardReceivablesOverviewStats;
use App\Filament\Widgets\Financial\FinancialCategoryChart;
use App\Filament\Widgets\Financial\FinancialDailyFlowChart;
use App\Filament\Widgets\Financial\FinancialOverviewStats;
use App\Filament\Widgets\Financial\FinancialPaymentMethodChart;
use App\Filament\Widgets\Financial\RecentFinancialEntriesTable;
use App\Filament\Widgets\Financial\UpcomingCardReceiptsTable;
use App\Models\CategoriaLancamento;
use App\Support\Financeiro\CategoryBadge;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as FilamentDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;

class FinancialDashboard extends FilamentDashboard
{
    use HasFiltersForm;

    public static function canAccess(): bool
    {
        return LancamentoResource::canViewAny();
    }

    protected static string $routePath = '/financeiro';

    protected static ?string $title = 'Dashboard financeiro';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = -1;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('data_inicio')
                    ->label('Início')
                    ->native(false),
                DatePicker::make('data_fim')
                    ->label('Fim')
                    ->native(false),
                EnumSelectOptions::apply(Select::make('status'), StatusLacamento::class)
                    ->label('Status')
                    ->multiple()
                    ->default([StatusLacamento::Pago->value, StatusLacamento::Parcial->value])
                    ->placeholder('Pagos e parciais'),
                Select::make('tipo')
                    ->label('Tipo de lançamento')
                    ->native(false)
                    ->multiple()
                    ->options(TipoLacamento::class),
                Select::make('categoria_lancamento_id')
                    ->label('Categoria')
                    ->native(false)
                    ->allowHtml()
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => CategoryBadge::options(CategoriaLancamento::query())),
                EnumSelectOptions::apply(Select::make('forma_pagamento'), FormaPagamento::class)
                    ->label('Forma de pagamento')
                    ->multiple(),
                EnumSelectOptions::apply(Select::make('status_recebimento_cartao'), CardReceiptStatus::class)
                    ->label('Situação do repasse')
                    ->multiple(),
                Select::make('modo_conciliacao_cartao')
                    ->label('Conciliação do cartão')
                    ->native(false)
                    ->multiple()
                    ->options(CardReconciliationMode::class),
            ]);
    }

    #[\Override]
    public function getWidgets(): array
    {
        return static::getFinancialWidgets();
    }

    /** @return list<class-string<Widget>> */
    public static function getFinancialWidgets(): array
    {
        return [
            FinancialOverviewStats::class,
            CardReceivablesOverviewStats::class,
            FinancialDailyFlowChart::class,
            CardReceiptsForecastChart::class,
            FinancialCategoryChart::class,
            FinancialPaymentMethodChart::class,
            UpcomingCardReceiptsTable::class,
            RecentFinancialEntriesTable::class,
        ];
    }

    #[\Override]
    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'xl' => 2,
        ];
    }
}
