<?php

namespace App\Support\Campistas;

use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final class FamilyLedgerEntries
{
    public static function visibleTo(?User $user, Campista $family): Collection
    {
        if (! $user?->can('viewAny', Lancamento::class)) {
            return collect();
        }

        return self::query($family)->get()
            ->filter(fn (Lancamento $entry): bool => $user->can('view', $entry));
    }

    /** @return Builder<Lancamento> */
    public static function query(Campista $family): Builder
    {
        return self::queryByFamilyIds($family->getMorphClass(), [$family->getKey()]);
    }

    /**
     * @param list<int> $familyIds
     * @return Collection<int, Collection<int, Lancamento>>
     */
    public static function visibleByFamily(User $user, array $familyIds): Collection
    {
        if ($familyIds === [] || ! $user->can('viewAny', Lancamento::class)) {
            return collect();
        }

        $familyType = (new Campista)->getMorphClass();
        $entries = self::queryByFamilyIds($familyType, $familyIds)->get()->keyBy('id');
        $wanted = array_fill_keys($familyIds, true);
        $groups = collect();
        foreach ($entries as $entry) {
            if (! $user->can('view', $entry)) {
                continue;
            }

            $origin = $entry->estorno_de === null ? $entry : $entries->get($entry->estorno_de);
            $charge = $origin?->cobranca_de === null ? $origin : $entries->get($origin->cobranca_de);
            $owners = $entry->items->pluck('campista_id');
            if ($charge?->registration_type === $familyType && isset($wanted[$charge->registration_id])) {
                $owners->push($charge->registration_id);
            }

            foreach ($owners->unique() as $id) {
                if (! $groups->has($id)) {
                    $groups->put($id, collect());
                }

                $familyEntry = clone $entry;
                $familyEntry->setRelation('items', $entry->items->where('campista_id', $id)->values());
                $groups->get($id)->push($familyEntry);
            }
        }

        return $groups;
    }

    /** @return Builder<Lancamento> */
    private static function queryByFamilyIds(string $registrationType, array $familyIds): Builder
    {
        $charges = Lancamento::query()->select('id')
            ->where('registration_type', $registrationType)
            ->whereIntegerInRaw('registration_id', $familyIds);

        $chargesAndPayments = Lancamento::query()->select('id')
            ->whereIn('id', clone $charges)
            ->orWhereIn('cobranca_de', $charges);

        $familyItems = fn (Builder|HasMany $query) => $query->whereIntegerInRaw('campista_id', $familyIds);

        return Lancamento::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('id', clone $chargesAndPayments)
                ->orWhereIn('estorno_de', $chargesAndPayments)
                ->orWhereHas('items', $familyItems))
            ->with(['items' => $familyItems])
            ->withSum('payments', 'valor')
            ->orderByDesc('data')
            ->orderByDesc('id');
    }
}
