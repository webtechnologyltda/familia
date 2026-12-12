<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Enums\StatusLacamento;
use App\Filament\Actions\DeleteLedgerEntry;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\LinkedRegistrations;
use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewLancamento extends ViewRecord
{
    protected static string $resource = LancamentoResource::class;

    public function getTitle(): string
    {
        return 'Detalhes do lançamento';
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make(), DeleteLedgerEntry::make()];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.resources.lancamento-resource.receipt')
                ->columnSpanFull()
                ->viewData(fn (Lancamento $record): array => $this->receiptData($record)),
        ]);
    }

    private function receiptData(Lancamento $entry): array
    {
        $entry->loadMissing(['categoria', 'items.categoria', 'payments']);
        ['origin' => $origin, 'refundOrigin' => $refundOrigin, 'registrations' => $registrations, 'itemRegistrations' => $itemRegistrations]
            = LinkedRegistrations::forEntry($entry);

        $payments = $entry->payments;
        if ($payments->isNotEmpty() && $entry->status === StatusLacamento::Pago && $entry->valor !== 0) {
            $payments = $payments->concat([$entry]);
        }

        $cardReceipts = collect();
        if (RecebimentoCartaoResource::canViewAny()) {
            $entry->loadMissing(['recebimentosCartao', 'payments.recebimentosCartao']);
            $cardReceipts = $entry->recebimentosCartao
                ->concat($entry->payments->flatMap->recebimentosCartao)
                ->filter(fn (RecebimentoCartao $receipt): bool => RecebimentoCartaoResource::canView($receipt))
                ->sortBy('previsto_em');
        }

        $attachments = [];
        foreach ((array) $entry->comprovante as $index => $file) {
            if (is_int($index) && is_string($file) && filled($file)) {
                $attachments[] = [
                    'download' => route('financeiro.comprovante', [$entry, $index]),
                    'preview' => route('financeiro.comprovante.preview', [$entry, $index]),
                ];
            }
        }

        return [
            'entry' => $entry,
            'origin' => $origin && LancamentoResource::canView($origin) ? $origin : null,
            'refundOrigin' => $refundOrigin && LancamentoResource::canView($refundOrigin) ? $refundOrigin : null,
            'payments' => $payments->sortBy(['data', 'id'])->values(),
            'cardReceipts' => $cardReceipts,
            'registrations' => $registrations,
            'itemRegistrations' => $itemRegistrations,
            'attachments' => $attachments,
        ];
    }
}
