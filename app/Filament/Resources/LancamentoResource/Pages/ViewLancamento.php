<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Resources\LancamentoResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ViewLancamento extends ViewRecord
{
    use Concerns\HasLancamentoHelpAction;

    protected static string $resource = LancamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->lancamentoHelpAction(), EditAction::make()];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Lançamento')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('nome')->label('Nome')->columnSpanFull(),
                TextEntry::make('valor')->label('Valor')->money('BRL', divideBy: 100),
                TextEntry::make('tipo')->badge(),
                TextEntry::make('status')->badge(),
                TextEntry::make('data')->date('d/m/Y'),
                TextEntry::make('forma_pagamento')->label('Pagamento')->badge(),
                TextEntry::make('categorias')->state(fn ($record) => $record->categoryNames())->label('Categoria')->placeholder('Sem categoria'),
                TextEntry::make('comprador')->placeholder('—'),
                TextEntry::make('quantidade_parcelas_cartao')->label('Parcelas no cartão')->placeholder('—'),
                TextEntry::make('lote_pagamento')->label('Lote')->copyable()->placeholder('—'),
                TextEntry::make('registration_id')->label('Inscrição vinculada')->visible(fn ($record) => filled($record->registration_id)),
                TextEntry::make('cobranca_de')->label('Cobrança de origem')->visible(fn ($record) => filled($record->cobranca_de)),
                TextEntry::make('estorno_de')->label('Estorno do lançamento')->visible(fn ($record) => filled($record->estorno_de)),
                TextEntry::make('descricao')->label('Descrição')->columnSpanFull()->placeholder('—'),
            ]),
            Section::make('Itens do lançamento')->columnSpanFull()->visible(fn ($record) => $record->items->isNotEmpty())->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(3)->schema([
                    TextEntry::make('nome')->label('Item'),
                    TextEntry::make('categoria.nome')->label('Categoria')->placeholder('Sem categoria'),
                    TextEntry::make('valor')->money('BRL', divideBy: 100),
                ]),
            ]),
            Section::make('Repasses do cartão')->columnSpanFull()
                ->visible(fn ($record) => \App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource::canViewAny() && $record->recebimentosCartao->isNotEmpty())
                ->schema([
                    RepeatableEntry::make('recebimentosCartao')->hiddenLabel()->columns(4)->schema([
                        TextEntry::make('numero_repasse')->label('Repasse'),
                        TextEntry::make('previsto_em')->label('Previsto em')->date('d/m/Y'),
                        TextEntry::make('valor')->money('BRL', divideBy: 100),
                        TextEntry::make('status')->badge(),
                    ]),
                ]),
            Section::make('Comprovantes')->columnSpanFull()->visible(fn ($record) => filled($record->comprovante))->schema([
                TextEntry::make('documentos')->hiddenLabel()->state(function ($record) {
                    $links = [];
                    foreach ((array) $record->comprovante as $index => $file) {
                        if (is_string($file) && $file !== '') {
                            $url = route('financeiro.comprovante', [$record, $index]);
                            $links[] = '<a class="fi-link" href="'.e($url).'">Baixar comprovante '.(count($links) + 1).'</a>';
                        }
                    }

                    return new HtmlString(implode('<br>', $links));
                }),
            ]),
        ]);
    }
}
