<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\RecebimentoCartao;
use App\Models\User;

class RecebimentoCartaoPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleEnum::Administrador->getLabel(), 'web') || $user->can('view_any_recebimento_cartao');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, RecebimentoCartao $recebimentoCartao): bool
    {
        return $user->hasRole(RoleEnum::Administrador->getLabel(), 'web') || $user->can('view_recebimento_cartao');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, RecebimentoCartao $recebimentoCartao): bool
    {
        return false;
    }

    public function reconcile(User $user): bool
    {
        return $user->canManagePayments() && $user->can('reconcile_recebimento_cartao');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, RecebimentoCartao $recebimentoCartao): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, RecebimentoCartao $recebimentoCartao): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, RecebimentoCartao $recebimentoCartao): bool
    {
        return false;
    }
}
