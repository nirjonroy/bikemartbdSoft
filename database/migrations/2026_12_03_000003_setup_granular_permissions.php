<?php

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::allNames() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $legacyMapping = PermissionCatalog::legacyMapping();

        Role::query()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->get()
            ->each(function (Role $role) use ($legacyMapping) {
                if ($role->name === 'super-admin') {
                    $role->syncPermissions(PermissionCatalog::allNames());
                    return;
                }

                $currentPermissions = $role->permissions->pluck('name');
                $expanded = collect();

                foreach ($currentPermissions as $permissionName) {
                    if (array_key_exists($permissionName, $legacyMapping)) {
                        $expanded = $expanded->merge($legacyMapping[$permissionName]);
                    } else {
                        $expanded->push($permissionName);
                    }
                }

                if ($expanded->isNotEmpty()) {
                    $role->syncPermissions($expanded->unique()->values()->all());
                }
            });

        if (Schema::hasTable('model_has_permissions')) {
            User::query()
                ->with('permissions')
                ->get()
                ->each(function (User $user) use ($legacyMapping) {
                    if ($user->permissions->isEmpty()) {
                        return;
                    }

                    $expanded = collect();

                    foreach ($user->permissions->pluck('name') as $permissionName) {
                        if (array_key_exists($permissionName, $legacyMapping)) {
                            $expanded = $expanded->merge($legacyMapping[$permissionName]);
                        } else {
                            $expanded->push($permissionName);
                        }
                    }

                    $user->syncPermissions($expanded->unique()->values()->all());
                });
        }

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_keys($legacyMapping))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Granular permissions remain in place on rollback.
    }
};
