<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            PermissionCatalog::register();
            foreach (RoleEnum::cases() as $profile) {
                $role = Role::firstOrCreate(['name' => $profile->getLabel(), 'guard_name' => 'web']);
                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions(PermissionCatalog::defaultsFor($profile));
                }
            }
        });
    }
}
