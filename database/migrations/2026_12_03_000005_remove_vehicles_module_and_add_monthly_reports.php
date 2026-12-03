<?php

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

        $monthlyPermissions = [
            'view monthly purchase report',
            'view monthly sell report',
        ];

        foreach ($monthlyPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['super-admin', 'manager'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($monthlyPermissions));

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['view vehicles', 'create vehicles', 'edit vehicles', 'delete vehicles'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['view monthly purchase report', 'view monthly sell report'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
