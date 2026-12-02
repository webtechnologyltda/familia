<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rolesWithPermissions = '[{"name":"Super Administrador","guard_name":"web","permissions":["view_any_campista","view_campista","create_campista","update_campista","updateTribo_campista","delete_campista","delete_any_campista","audit_campista","restoreAudit_campista","export_campista","view_any_lancamento","create_lancamento","update_lancamento","delete_lancamento","delete_any_lancamento","view_role","view_any_role","create_role","update_role","delete_role","delete_any_role","view_any_tribo","create_tribo","update_tribo","delete_tribo","delete_any_tribo","audit_tribo","restoreAudit_tribo","view_any_user","create_user","update_user","delete_user","delete_any_user","page_GeneralSettingsPage","widget_GeneralStatsOverview","widget_InscriptionsByAgeChart","widget_InscriptionsByCityChart","widget_InscriptionsBySexChart","widget_VlvFormDataChart","widget_UtilizaRemedioTableWidget"]}]';
        static::makeRolesWithPermissions($rolesWithPermissions);
        $extra = ['report_health', 'export_lancamento', 'export_equipe_trabalho', 'reconcile_recebimento_cartao',
            'view_any_audit', 'view_audit', 'view_any_recebimento_cartao', 'view_recebimento_cartao'];
        foreach (['grupo_equipe_trabalho', 'categoria_lancamento', 'equipe::trabalho'] as $resource) {
            foreach (['view_any', 'view', 'create', 'update', 'delete', 'delete_any'] as $ability) {
                $extra[] = $ability.'_'.$resource;
            }
        }
        $permissionModel = config('permission.models.permission');
        foreach ($extra as $name) {
            $permissionModel::findOrCreate($name, 'web');
        }
        $this->command->info('Shield Seeding Completed.');
    }

    protected static function makeRolesWithPermissions(string $rolesWithPermissions): void
    {
        if (! blank($rolePlusPermissions = json_decode($rolesWithPermissions, true))) {
            /** @var Model $roleModel */
            $roleModel = config('permission.models.role');
            /** @var Model $permissionModel */
            $permissionModel = config('permission.models.permission');

            foreach ($rolePlusPermissions as $rolePlusPermission) {
                $role = $roleModel::firstOrCreate([
                    'name' => $rolePlusPermission['name'],
                    'guard_name' => $rolePlusPermission['guard_name'],
                ]);

                if (! blank($rolePlusPermission['permissions'])) {
                    $permissionModels = collect($rolePlusPermission['permissions'])
                        ->map(fn ($permission) => $permissionModel::firstOrCreate([
                            'name' => $permission,
                            'guard_name' => $rolePlusPermission['guard_name'],
                        ]))
                        ->all();

                    $role->givePermissionTo($permissionModels);
                }
            }
        }
    }

    public static function makeDirectPermissions(string $directPermissions): void
    {
        if (! blank($permissions = json_decode($directPermissions, true))) {
            /** @var Model $permissionModel */
            $permissionModel = config('permission.models.permission');

            foreach ($permissions as $permission) {
                if ($permissionModel::whereName($permission)->doesntExist()) {
                    $permissionModel::create([
                        'name' => $permission['name'],
                        'guard_name' => $permission['guard_name'],
                    ]);
                }
            }
        }
    }
}
