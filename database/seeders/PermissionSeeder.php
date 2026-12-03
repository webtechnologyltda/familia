<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        PermissionCatalog::register();
        Role::findOrCreate('Super Administrador', 'web');
    }
}
