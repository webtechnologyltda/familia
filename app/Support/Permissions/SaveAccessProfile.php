<?php

namespace App\Support\Permissions;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class SaveAccessProfile
{
    public function save(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            if ($role->exists) {
                $role = Role::where('guard_name', 'web')->lockForUpdate()->findOrFail($role->getKey());
            }

            Gate::authorize($role->exists ? 'update' : 'create', $role->exists ? $role : Role::class);
            $names = PermissionCatalog::names();
            $values = Validator::make($data, [
                'access' => ['present', 'array', 'list'],
                'access.*' => ['string', 'distinct', Rule::in($names)],
            ])->validate();

            if (! $role->isSystem()) {
                $role->name = $data['name'];
            }
            $role->guard_name = 'web';
            $role->save();

            $legacy = $role->permissions()->whereNotIn('name', $names)->get();
            $selected = Permission::where('guard_name', 'web')->whereIn('name', $values['access'])->get();
            foreach (array_diff($values['access'], $selected->pluck('name')->all()) as $missing) {
                $selected->push(Permission::findOrCreate($missing, 'web'));
            }
            $before = $role->permissions()->pluck('name')->sort()->values()->all();
            $permissions = $legacy->merge($selected);
            $role->syncPermissions($permissions);
            $after = $permissions->pluck('name')->sort()->values()->all();
            if ($before !== $after) {
                \App\Models\Audit::recordEvent($role, 'permissions_updated', ['permissions' => $before], ['permissions' => $after]);
            }

            return $role;
        });
    }
}
