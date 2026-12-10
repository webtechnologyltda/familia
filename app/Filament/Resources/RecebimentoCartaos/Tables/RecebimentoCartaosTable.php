<?php

namespace App\Filament\Resources\RecebimentoCartaos\Tables;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Filament\Forms\EnumSelectOptions;
use App\Models\RecebimentoCartao;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class RecebimentoCartaosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('lancamento'))
            ->columns([
                TextColumn::make('lancamento.nome')->label('Lançamento')->searchable()->sortable(),
                TextColumn::make('numero_repasse')->label('Repasse')->formatStateUsing(fn (int $state, RecebimentoCartao $record): string => "{$state}/{$record->total_repasses}"),
                TextColumn::make('valor')->money('BRL', divideBy: 100)->sortable(),
                TextColumn::make('previsto_em')->label('Previsto em')->date('d/m/Y')->sortable(),
                TextColumn::make('recebido_em')->label('Recebido em')->dateTime('d/m/Y H:i')->placeholder('Ainda não recebido')->sortable(),
                TextColumn::make('modo_conciliacao')->label('Conciliação')->badge(),
                TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(CardReceiptStatus::class)
                    ->modifyFormFieldUsing(fn (Select $select) => EnumSelectOptions::apply($select, CardReceiptStatus::class)),
                SelectFilter::make('modo_conciliacao')->label('Conciliação')->options(CardReconciliationMode::class),
                Filter::make('vencidos')
                    ->label('Vencidos a receber')
                    ->query(fn (Builder $query): Builder => $query
                        ->where('status', CardReceiptStatus::Expected->value)
                        ->whereDate('previsto_em', '<', today())),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('conciliar')
                    ->label('Conciliar')
                    ->icon('heroicon-o-check-circle')
                    ->authorize('reconcile')
                    ->visible(fn (RecebimentoCartao $record): bool => $record->status === CardReceiptStatus::Expected)
                    ->schema([
                        DateTimePicker::make('recebido_em')->label('Recebido em')->default(now())->required(),
                        Textarea::make('observacao')->label('Observação')->maxLength(1000),
                    ])
                    ->databaseTransaction()
                    ->action(function (array $data, RecebimentoCartao $record): void {
                        Gate::authorize('reconcile', $record);
                        $record->update([
                            'status' => CardReceiptStatus::Received,
                            'recebido_em' => $data['recebido_em'],
                            'conciliado_por' => auth()->id(),
                            'observacao' => $data['observacao'] ?? null,
                        ]);
                        Notification::make()->success()->title('Repasse conciliado e incluído no caixa')->send();
                    }),
                Action::make('desfazerConciliacao')
                    ->label('Desfazer')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->authorize('reconcile')
                    ->visible(fn (RecebimentoCartao $record): bool => $record->status === CardReceiptStatus::Received)
                    ->requiresConfirmation()
                    ->schema([Textarea::make('observacao')->label('Justificativa')->required()->maxLength(1000)])
                    ->databaseTransaction()
                    ->action(function (array $data, RecebimentoCartao $record): void {
                        Gate::authorize('reconcile', $record);
                        $record->update([
                            'status' => CardReceiptStatus::Expected,
                            'recebido_em' => null,
                            'conciliado_por' => null,
                            'observacao' => $data['observacao'],
                        ]);
                        Notification::make()->warning()->title('Conciliação desfeita e valor removido do caixa')->send();
                    }),
            ]);
    }
}
