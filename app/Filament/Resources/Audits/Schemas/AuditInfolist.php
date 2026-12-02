<?php

namespace App\Filament\Resources\Audits\Schemas;

use App\Support\Auditing\AuditPresenter;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class AuditInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Resumo da ação')
                    ->description('Identificação do evento e da entidade afetada.')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->schema([
                        TextEntry::make('event')
                            ->label('Evento')
                            ->badge()
                            ->formatStateUsing(fn (mixed $state): string => AuditPresenter::eventLabel($state))
                            ->color(fn (mixed $state): string => AuditPresenter::eventColor($state)),
                        TextEntry::make('created_at')
                            ->label('Registrado em')
                            ->icon('heroicon-o-clock')
                            ->dateTime('d/m/Y H:i:s'),
                        TextEntry::make('auditable_type')
                            ->label('Entidade')
                            ->icon('heroicon-o-cube')
                            ->formatStateUsing(fn (mixed $state): string => AuditPresenter::entityLabel($state)),
                        TextEntry::make('auditable_id')
                            ->label('ID da entidade')
                            ->icon('heroicon-o-hashtag'),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                        'xl' => 4,
                    ]),
                Section::make('Identidade e origem')
                    ->description('Quem executou a ação e se houve impersonação administrativa.')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        View::make('filament.resources.audits.actor-summary'),
                    ]),
                Section::make('Alterações registradas')
                    ->description('Comparação segura dos valores antes e depois da operação.')
                    ->icon('heroicon-o-arrows-right-left')
                    ->schema([
                        View::make('filament.resources.audits.value-comparison'),
                    ]),
                Section::make('Contexto técnico')
                    ->description('Informações úteis para rastrear a origem da requisição.')
                    ->icon('heroicon-o-command-line')
                    ->schema([
                        View::make('filament.resources.audits.device-summary')
                            ->columnSpanFull(),
                        TextEntry::make('ip_address')
                            ->label('Endereço IP')
                            ->icon('heroicon-o-map-pin')
                            ->placeholder('Não identificado'),
                        TextEntry::make('url')
                            ->label('Rota acessada')
                            ->icon('heroicon-o-link')
                            ->copyable()
                            ->placeholder('Não identificada')
                            ->columnSpan(2),
                        TextEntry::make('tags')
                            ->label('Marcadores')
                            ->badge()
                            ->separator(',')
                            ->placeholder('Sem marcadores')
                            ->columnSpanFull(),
                        TextEntry::make('user_agent')
                            ->label('User agent completo')
                            ->fontFamily('mono')
                            ->copyable()
                            ->placeholder('Não identificado')
                            ->columnSpanFull(),
                    ])
                    ->columns(3)
                    ->collapsed(),
            ]);
    }
}
