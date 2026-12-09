<?php

namespace App\Support\Auth;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final class InitialAdminSetup
{
    public static function isAvailable(): bool
    {
        $state = DB::table('admin_setup')->find(1);

        return $state && ! $state->completed && ! User::exists();
    }

    public static function create(#[SensitiveParameter] array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $setup = DB::table('admin_setup')->where('id', 1);
            $state = $setup->lockForUpdate()->first();
            abort_unless($state && ! $state->completed && ! User::exists(), 404);

            $user = User::create($data);
            $user->assignRole(Role::findOrCreate(RoleEnum::SuperAdministrador->getLabel(), 'web'));
            $setup->update(['completed' => true]);

            return $user;
        });
    }
}
