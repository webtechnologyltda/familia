<?php

namespace App\Filament\Resources\LancamentoResource;

use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LinkedRegistrations
{
    public static function forEntry(Lancamento $entry): array
    {
        $entry->loadMissing(['items', 'paymentOrigin']);
        $origin = $entry->paymentOrigin;
        $refundOrigin = $entry->estorno_de
            ? Lancamento::with('paymentOrigin')->find($entry->estorno_de)
            : null;

        $registrationEntry = collect([$entry, $origin, $refundOrigin, $refundOrigin?->paymentOrigin])
            ->first(fn (?Lancamento $record): bool => $record?->registration_id !== null);
        $registration = self::directRegistration($registrationEntry);
        $itemRegistrations = self::itemRegistrations($entry, $origin ?? $refundOrigin);

        $registrations = $registration ? [$registration] : [];

        foreach ($itemRegistrations as $itemRegistration) {
            if (! $itemRegistration['record']->is($registration['record'] ?? null)) {
                $registrations[] = $itemRegistration;
            }
        }

        return [
            'origin' => $origin,
            'refundOrigin' => $refundOrigin,
            'registrations' => $registrations,
            'itemRegistrations' => $itemRegistrations,
        ];
    }

    private static function directRegistration(?Lancamento $entry): ?array
    {
        $resource = match ($entry?->registration_type) {
            (new Campista)->getMorphClass() => CampistaResource::class,
            (new EquipeTrabalho)->getMorphClass() => EquipeTrabalhoResource::class,
            default => null,
        };

        if ($resource === null || ! $resource::canAccess()) {
            return null;
        }

        $registration = $resource::getEloquentQuery()->find($entry->registration_id);
        if (! $registration || ! $resource::canView($registration)) {
            return null;
        }

        return self::cardData($registration, $resource);
    }

    private static function itemRegistrations(Lancamento $entry, ?Lancamento $origin): array
    {
        if (! CampistaResource::canAccess()) {
            return [];
        }

        $ids = $entry->items->pluck('campista_id')->filter();
        if ($ids->isEmpty() && $origin) {
            $ids = $origin->items->pluck('campista_id')->filter();
        }
        if ($ids->isEmpty()) {
            return [];
        }

        return CampistaResource::getEloquentQuery()
            ->findMany($ids->unique()->values())
            ->filter(fn (Campista $family): bool => CampistaResource::canView($family))
            ->mapWithKeys(fn (Campista $family): array => [$family->getKey() => self::cardData($family, CampistaResource::class)])
            ->all();
    }

    private static function cardData(Campista|EquipeTrabalho $registration, string $resource): array
    {
        return [
            'record' => $registration,
            'url' => $resource::getUrl('view', ['record' => $registration]),
            'photo' => self::photoUrl($registration),
        ];
    }

    public static function photoUrl(Campista|EquipeTrabalho $registration): ?string
    {
        $photo = $registration->avatar_url;
        if (blank($photo)) {
            return $registration instanceof EquipeTrabalho ? asset(EquipeTrabalhoResource::DEFAULT_AVATAR) : null;
        }

        return Str::startsWith($photo, ['https://', 'http://'])
            ? $photo
            : Storage::disk('public')->url($photo);
    }
}
