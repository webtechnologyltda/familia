<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Enums\StatusLacamento;
use App\Filament\Actions\DeleteLedgerEntry;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\RecebimentoCartaos\RecebimentoCartaoResource;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $entry->loadMissing(['categoria', 'items.categoria', 'payments', 'paymentOrigin']);
        $origin = $entry->paymentOrigin;
        $refundOrigin = $entry->estorno_de
            ? Lancamento::with('paymentOrigin')->find($entry->estorno_de)
            : null;
        $registrationEntry = collect([$entry, $origin, $refundOrigin, $refundOrigin?->paymentOrigin])
            ->first(fn (?Lancamento $record): bool => $record?->registration_id !== null);
        [$registration, $registrationUrl] = $this->linkedRegistration($registrationEntry);
        $itemRegistrations = $this->itemRegistrations($entry, $origin, $refundOrigin);
        $registrations = [];
        if ($registration) {
            $registrations[] = [
                'record' => $registration,
                'url' => $registrationUrl,
                'photo' => $this->registrationPhotoUrl($registration->avatar_url),
            ];
        }
        foreach ($itemRegistrations as $itemRegistration) {
            if (! $itemRegistration['record']->is($registration)) {
                $registrations[] = $itemRegistration;
            }
        }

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

    private function itemRegistrations(Lancamento $entry, ?Lancamento $origin, ?Lancamento $refundOrigin): array
    {
        if (! CampistaResource::canAccess()) {
            return [];
        }

        $ids = $entry->items->pluck('campista_id')->filter();
        if ($ids->isEmpty() && ($previous = $origin ?? $refundOrigin)) {
            $ids = $previous->items->pluck('campista_id')->filter();
        }
        if ($ids->isEmpty()) {
            return [];
        }

        return CampistaResource::getEloquentQuery()
            ->findMany($ids->unique()->values())
            ->filter(fn (Campista $family): bool => CampistaResource::canView($family))
            ->mapWithKeys(fn (Campista $family) => [$family->getKey() => [
                'record' => $family,
                'url' => CampistaResource::getUrl('view', ['record' => $family]),
                'photo' => $this->registrationPhotoUrl($family->avatar_url),
            ]])->all();
    }

    /** @return array{Campista|EquipeTrabalho|null, string|null} */
    private function linkedRegistration(?Lancamento $entry): array
    {
        $resource = match ($entry?->registration_type) {
            (new Campista)->getMorphClass() => CampistaResource::class,
            (new EquipeTrabalho)->getMorphClass() => EquipeTrabalhoResource::class,
            default => null,
        };

        if ($resource === null || ! $resource::canAccess()) {
            return [null, null];
        }

        $registration = $resource::getEloquentQuery()->find($entry->registration_id);
        if (! $registration || ! $resource::canView($registration)) {
            return [null, null];
        }

        return [$registration, $resource::getUrl('view', ['record' => $registration])];
    }

    private function registrationPhotoUrl(?string $photo): ?string
    {
        if (blank($photo)) {
            return null;
        }

        return Str::startsWith($photo, ['https://', 'http://'])
            ? $photo
            : Storage::disk('public')->url($photo);
    }
}
