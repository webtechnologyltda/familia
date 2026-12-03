<?php

namespace App\Policies;

use App\Models\GrupoEquipeTrabalho;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class GrupoEquipeTrabalhoPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('view_any_grupo_equipe_trabalho');
    }

    public function view(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('view_grupo_equipe_trabalho');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('create_grupo_equipe_trabalho');
    }

    public function update(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('update_grupo_equipe_trabalho');
    }

    public function delete(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('delete_grupo_equipe_trabalho');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('delete_any_grupo_equipe_trabalho');
    }

    public function restore(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('restore_grupo_equipe_trabalho');
    }

    public function forceDelete(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('force_delete_grupo_equipe_trabalho');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('force_delete_any_grupo_equipe_trabalho');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('restore_any_grupo_equipe_trabalho');
    }

    public function replicate(AuthUser $authUser, GrupoEquipeTrabalho $grupoEquipeTrabalho): bool
    {
        return $authUser->can('replicate_grupo_equipe_trabalho');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('reorder_grupo_equipe_trabalho');
    }
}
