<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const REMOVED_PERMISSIONS = [
        'view supplier customer report',
        'view trending products report',
        'view items report',
        'view product purchase report',
        'view product sell report',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', self::REMOVED_PERMISSIONS)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::REMOVED_PERMISSIONS as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['super-admin', 'manager'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo(self::REMOVED_PERMISSIONS));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
