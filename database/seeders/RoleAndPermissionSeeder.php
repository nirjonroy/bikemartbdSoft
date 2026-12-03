<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = PermissionCatalog::allNames();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'super-admin' => $permissions,
            'manager' => array_merge([
                'view dashboard',
                'view locations', 'create locations', 'edit locations', 'delete locations',
                'view brands', 'create brands', 'edit brands', 'delete brands',
                'view vehicles', 'create vehicles', 'edit vehicles', 'delete vehicles',
                'view purchases', 'create purchases', 'edit purchases', 'delete purchases',
                'view sales', 'create sales', 'edit sales', 'delete sales', 'print sales invoice',
                'view expenses', 'create expenses', 'edit expenses', 'delete expenses',
                'view business settings', 'edit business settings',
                'view profile', 'edit profile', 'delete profile',
            ], PermissionCatalog::reportPermissionNames()),
            'purchase-operator' => [
                'view dashboard',
                'view brands', 'create brands', 'edit brands',
                'view vehicles', 'create vehicles', 'edit vehicles',
                'view purchases', 'create purchases', 'edit purchases',
                'view profile', 'edit profile',
            ],
            'sales-operator' => [
                'view dashboard',
                'view vehicles', 'create vehicles',
                'view sales', 'create sales', 'edit sales', 'print sales invoice',
                'view profile', 'edit profile',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
