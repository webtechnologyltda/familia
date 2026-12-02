<?php

namespace App\Filament\Resources\Audits\Tables;

use App\Models\Audit;
use App\Models\User;
use App\Support\Auditing\AuditPresenter;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->select(self::listColumns())
                ->with(['user', 'impersonator']))
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('impersonation_indicator')
                    ->label('Origem')
                    ->state(fn (Audit $record): bool => filled($record->getAttribute('impersonate_id')))
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->falseIcon(false)
                    ->trueColor('warning')
                    ->tooltip(fn (Audit $record): ?string => filled($record->getAttribute('impersonate_id'))
                        ? 'Ação realizada durante uma sessão de impersonação.'
                        : null)
                    ->alignCenter(),
                TextColumn::make('event')
                    ->label('Evento')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => AuditPresenter::eventLabel($state))
                    ->color(fn (mixed $state): string => AuditPresenter::eventColor($state))
                    ->searchable(),
                TextColumn::make('auditable_type')
                    ->label('Entidade')
                    ->formatStateUsing(fn (mixed $state): string => AuditPresenter::entityLabel($state))
                    ->description(fn (Audit $record): string => "ID {$record->auditable_id}")
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Usuário da ação')
                    ->state(fn (Audit $record): string => AuditPresenter::actorName($record))
                    ->description(fn (Audit $record): ?string => AuditPresenter::actorEmail($record))
                    ->searchable(),
                TextColumn::make('impersonator.name')
                    ->label('Impersonado por')
                    ->state(fn (Audit $record): ?string => AuditPresenter::impersonatorName($record))
                    ->placeholder('Ação direta')
                    ->toggleable(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->icon('heroicon-o-map-pin')
                    ->searchable()
                    ->toggleable(),
                ViewColumn::make('user_agent')
                    ->label('Dispositivo')
                    ->view('filament.resources.audits.columns.device')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Registrado em')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns([
                'default' => 1,
                'md' => 2,
                'xl' => 4,
            ])
            ->filters([
                TernaryFilter::make('impersonate_id')
                    ->label('Origem da ação')
                    ->placeholder('Todas as origens')
                    ->trueLabel('Sessão impersonada')
                    ->falseLabel('Ação direta')
                    ->indicator('Origem')
                    ->nullable(),
                SelectFilter::make('event')
                    ->label('Evento')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(self::eventOptions()),
                SelectFilter::make('auditable_type')
                    ->label('Entidade')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => Audit::query()
                        ->whereNotNull('auditable_type')
                        ->distinct()
                        ->pluck('auditable_type')
                        ->mapWithKeys(fn (string $type): array => [$type => AuditPresenter::entityLabel($type)])
                        ->sort()
                        ->all()),
                SelectFilter::make('user_id')
                    ->label('Usuário da ação')
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('created_at')
                    ->label('Período')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        DatePicker::make('created_from')
                            ->label('Registrado desde')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('created_until')
                            ->label('Registrado até')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['created_from'] ?? null,
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'] ?? null,
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '<=', $date),
                        )),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detalhes')
                    ->icon('heroicon-o-eye'),
            ])
            ->deferFilters()
            ->persistFiltersInSession()
            ->deferLoading()
            ->striped()
            ->defaultSort('id', 'desc')
            ->poll('30s');
    }

    /** @return array<int, string> */
    private static function listColumns(): array
    {
        return [
            'audits.id',
            'audits.event',
            'audits.auditable_type',
            'audits.auditable_id',
            'audits.user_type',
            'audits.user_id',
            'audits.impersonate_id',
            'audits.ip_address',
            'audits.user_agent',
            'audits.tags',
            'audits.created_at',
        ];
    }

    /** @return array<string, string> */
    private static function eventOptions(): array
    {
        return collect([
            'created',
            'updated',
            'deleted',
            'restored',
            'login',
            'logout',
            'permissions_updated',
            'impersonation_started',
            'impersonation_ended',
        ])->mapWithKeys(fn (string $event): array => [$event => AuditPresenter::eventLabel($event)])->all();
    }
}
