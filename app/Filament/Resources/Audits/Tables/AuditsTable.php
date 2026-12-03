<?php

namespace App\Filament\Resources\Audits\Tables;

use App\Models\Audit;
use App\Models\User;
use App\Support\Auditing\AuditPresenter;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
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
                ->addSelect([
                    'audits.new_values->nome as reference_nome', 'audits.new_values->name as reference_name', 'audits.new_values->cor as reference_cor',
                    'audits.old_values->nome as previous_nome', 'audits.old_values->name as previous_name', 'audits.old_values->cor as previous_cor',
                ])
                ->with(['user', 'impersonator']))
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('impersonation_indicator')
                    ->label('Origem')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (Audit $record): bool => filled($record->getAttribute('impersonate_id')))
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->falseIcon(false)
                    ->trueColor('warning')
                    ->tooltip(fn (Audit $record): ?string => filled($record->getAttribute('impersonate_id'))
                        ? 'Ação realizada durante uma sessão em nome de outra pessoa.'
                        : null)
                    ->alignCenter(),
                TextColumn::make('event')
                    ->label('Evento')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => AuditPresenter::eventLabel($state))
                    ->color(fn (mixed $state): string => AuditPresenter::eventColor($state))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereIn('event',
                        collect(self::eventOptions())->filter(fn ($label) => str_contains(mb_strtolower($label), mb_strtolower($search)))->keys())),
                TextColumn::make('auditable_type')
                    ->label('Área')
                    ->formatStateUsing(fn (mixed $state): string => AuditPresenter::entityLabel($state))
                    ->description(fn (Audit $record): string => AuditPresenter::reference($record))
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereLike('record_label', '%'.$search.'%')->orWhere('auditable_id', ctype_digit($search) ? $search : -1);
                        foreach (trans('audit.entities') as $model => $label) {
                            if (str_contains(mb_strtolower($label), mb_strtolower($search))) {
                                $query->orWhereLike('auditable_type', '%'.$model);
                            }
                        }
                    }),
                TextColumn::make('user.name')
                    ->label('Usuário da ação')
                    ->state(fn (Audit $record): string => AuditPresenter::actorName($record))
                    ->description(fn (Audit $record): ?string => AuditPresenter::actorEmail($record))
                    ->searchable(),
                TextColumn::make('impersonator.name')
                    ->label('Acesso em nome de outro usuário')
                    ->state(fn (Audit $record): ?string => AuditPresenter::impersonatorName($record))
                    ->placeholder('Ação direta')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->icon('heroicon-o-map-pin')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ViewColumn::make('user_agent')
                    ->label('Dispositivo')
                    ->view('filament.resources.audits.columns.device')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Registrado em')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns([
                'default' => 1,
                'md' => 2,
                'xl' => 4,
            ])
            ->filters([
                TernaryFilter::make('impersonate_id')
                    ->label('Origem da ação')
                    ->placeholder('Todas as origens')
                    ->trueLabel('Em nome de outra pessoa')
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
                    ->label('Área')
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
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->where(fn ($actor) => $actor->where('user_id', $id)->orWhere('impersonate_id', $id)))),
                SelectFilter::make('device')
                    ->label('Tipo de dispositivo')
                    ->options(['phone' => 'Celular', 'tablet' => 'Tablet', 'desktop' => 'Computador', 'unknown' => 'Não identificado'])
                    ->query(fn (Builder $query, array $data) => self::filterDevice($query, $data['value'] ?? null)),
                Filter::make('ip')
                    ->schema([TextInput::make('address')->label('Endereço IP')->maxLength(45)])
                    ->query(fn (Builder $query, array $data) => $query->when($data['address'] ?? null, fn ($q, $ip) => $q->where('ip_address', trim($ip)))),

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

    private static function filterDevice(Builder $query, ?string $value): Builder
    {
        $tablets = ['tablet', 'ipad'];
        $phones = ['mobile', 'android', 'iphone', 'ipod'];

        if ($value === 'unknown') {
            return $query->where(fn ($q) => $q->whereNull('user_agent')->orWhere('user_agent', ''));
        }
        if (! in_array($value, ['phone', 'tablet', 'desktop'], true)) {
            return $query;
        }
        $query->where('user_agent', '!=', '');
        foreach (match ($value) {
            'phone' => $tablets, 'desktop' => [...$tablets, ...$phones], default => []
        } as $token) {
            $query->whereNotLike('user_agent', '%'.$token.'%');
        }
        if ($value !== 'desktop') {
            $query->where(function ($q) use ($value, $tablets, $phones) {
                foreach ($value === 'tablet' ? $tablets : $phones as $token) {
                    $q->orWhereLike('user_agent', '%'.$token.'%');
                }
            });
        }

        return $query;
    }

    /** @return array<int, string> */
    private static function listColumns(): array
    {
        return [
            'audits.id',
            'audits.event',
            'audits.record_label',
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
        return trans('audit.events');
    }
}
