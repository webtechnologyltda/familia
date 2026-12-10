<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LancamentoPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleEnum::Administrador->getLabel(), 'web') || $user->can('view_any_lancamento');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Lancamento $lancamento): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canManagePayments() && $user->can('create_lancamento');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Lancamento $lancamento): bool
    {
        return $user->canManagePayments() && $user->can('update_lancamento');
    }

    public function registerPayment(User $user, Lancamento $lancamento): bool
    {
        return $this->update($user, $lancamento)
            && (! $lancamento->registration_id || $user->can('allocate_family_payment'));
    }

    public function allocatePayment(User $user): bool
    {
        return $user->canManagePayments() && $user->can(['update_lancamento', 'allocate_family_payment']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Lancamento $lancamento): bool
    {
        return $user->isSuperAdmin() || ($user->canManagePayments() && $user->can('delete_lancamento')
            && ! $lancamento->isLinkedCharge()
            && ! Lancamento::query()
                ->where('cobranca_de', $lancamento->getKey())
                ->orWhere('estorno_de', $lancamento->getKey())
                ->exists());
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->canManagePayments() && $user->can('delete_any_lancamento');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Lancamento $lancamento): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Lancamento $lancamento): bool
    {
        return false;
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Lancamento $lancamento): bool
    {
        return false;
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return false;
    }

    public function export(User $user): bool
    {
        return $user->can('export_lancamento');
    }
}
