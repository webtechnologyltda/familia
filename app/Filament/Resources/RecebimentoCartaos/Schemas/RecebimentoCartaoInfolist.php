<?php

namespace App\Filament\Resources\RecebimentoCartaos\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RecebimentoCartaoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Repasse da maquininha')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('lancamento.nome')->label('Lançamento')->columnSpan(2),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('numero_repasse')->label('Repasse')->formatStateUsing(fn (int $state, $record): string => "{$state}/{$record->total_repasses}"),
                        TextEntry::make('valor')->money('BRL', divideBy: 100),
                        TextEntry::make('modo_conciliacao')->label('Conciliação')->badge(),
                        TextEntry::make('previsto_em')->label('Previsto em')->date('d/m/Y'),
                        TextEntry::make('recebido_em')->label('Recebido em')->dateTime('d/m/Y H:i')->placeholder('Não conciliado'),
                        TextEntry::make('conciliadoPor.name')->label('Conciliado por')->placeholder('Automático ou não conciliado'),
                        TextEntry::make('observacao')->label('Observação')->placeholder('Sem observação')->columnSpanFull(),
                    ]),
            ]);
    }
}
