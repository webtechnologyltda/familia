<?php

namespace App\Policies;

use App\Models\FilamentException;
use App\Models\User;

class FilamentExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewMonitoring');
    }

    public function view(User $user, FilamentException $exception): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function delete(User $user, FilamentException $exception): bool
    {
        return false;
    }
}
