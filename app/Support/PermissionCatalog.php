<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PermissionCatalog
{
    public static function modules(): array
    {
        return [
            [
                'key' => 'brands',
                'label' => 'Brands',
                'icon' => 'bi-bookmark-star',
                'permissions' => [
                    'view brands' => 'View Brands',
                    'create brands' => 'Create Brand',
                    'edit brands' => 'Edit Brand',
                    'delete brands' => 'Delete Brand',
                ],
            ],
            [
                'key' => 'locations',
                'label' => 'Locations',
                'icon' => 'bi-geo-alt',
                'permissions' => [
                    'view locations' => 'View Locations',
                    'create locations' => 'Create Location',
                    'edit locations' => 'Edit Location',
                    'delete locations' => 'Delete Location',
                ],
            ],
            [
                'key' => 'vehicles',
                'label' => 'Vehicles',
                'icon' => 'bi-bicycle',
                'permissions' => [
                    'view vehicles' => 'View Vehicles',
                    'create vehicles' => 'Create Vehicle',
                    'edit vehicles' => 'Edit Vehicle',
                    'delete vehicles' => 'Delete Vehicle',
                ],
            ],
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'bi-speedometer2',
                'permissions' => [
                    'view dashboard' => 'View Dashboard',
                ],
            ],
            [
                'key' => 'purchases',
                'label' => 'Purchases',
                'icon' => 'bi-bag-check',
                'permissions' => [
                    'view purchases' => 'View Purchases',
                    'create purchases' => 'Create Purchase',
                    'edit purchases' => 'Edit Purchase',
                    'delete purchases' => 'Delete Purchase',
                ],
            ],
            [
                'key' => 'sales',
                'label' => 'Sales',
                'icon' => 'bi-cash-stack',
                'permissions' => [
                    'view sales' => 'View Sales',
                    'create sales' => 'Create Sale',
                    'edit sales' => 'Edit Sale',
                    'delete sales' => 'Delete Sale',
                    'print sales invoice' => 'Print Invoice',
                ],
            ],
            [
                'key' => 'expenses',
                'label' => 'Expenses',
                'icon' => 'bi-journal-text',
                'permissions' => [
                    'view expenses' => 'View Expenses',
                    'create expenses' => 'Create Expense',
                    'edit expenses' => 'Edit Expense',
                    'delete expenses' => 'Delete Expense',
                ],
            ],
            [
                'key' => 'reports',
                'label' => 'Reports',
                'icon' => 'bi-bar-chart-line',
                'permissions' => [
                    'view purchase sale report' => 'Purchase & Sale',
                    'view supplier customer report' => 'Supplier & Customer Report',
                    'view trending products report' => 'Trending Products',
                    'view items report' => 'Items Report',
                    'view product purchase report' => 'Product Purchase Report',
                    'view product sell report' => 'Product Sell Report',
                    'view purchase payment report' => 'Purchase Payment Report',
                    'view sell payment report' => 'Sell Payment Report',
                    'view expense report' => 'Expense Report',
                    'view activity log report' => 'Activity Log',
                ],
            ],
            [
                'key' => 'business_settings',
                'label' => 'Business Information',
                'icon' => 'bi-building-gear',
                'permissions' => [
                    'view business settings' => 'View Business Information',
                    'edit business settings' => 'Edit Business Information',
                ],
            ],
            [
                'key' => 'users',
                'label' => 'Users',
                'icon' => 'bi-people',
                'permissions' => [
                    'view users' => 'View Users',
                    'create users' => 'Create User',
                    'edit users' => 'Edit User',
                    'delete users' => 'Delete User',
                ],
            ],
            [
                'key' => 'roles',
                'label' => 'Roles',
                'icon' => 'bi-person-badge',
                'permissions' => [
                    'view roles' => 'View Roles',
                    'create roles' => 'Create Role',
                    'edit roles' => 'Edit Role',
                    'delete roles' => 'Delete Role',
                ],
            ],
            [
                'key' => 'permissions',
                'label' => 'Permissions',
                'icon' => 'bi-shield-lock',
                'permissions' => [
                    'view permissions' => 'View Permissions',
                    'create permissions' => 'Create Permission',
                    'edit permissions' => 'Edit Permission',
                    'delete permissions' => 'Delete Permission',
                ],
            ],
            [
                'key' => 'profile',
                'label' => 'Profile',
                'icon' => 'bi-person-circle',
                'permissions' => [
                    'view profile' => 'View Profile',
                    'edit profile' => 'Edit Profile & Password',
                    'delete profile' => 'Delete Own Account',
                ],
            ],
        ];
    }

    public static function allNames(): array
    {
        return collect(self::modules())
            ->flatMap(fn (array $module) => array_keys($module['permissions']))
            ->values()
            ->all();
    }

    public static function reportPermissionNames(): array
    {
        $reportsModule = collect(self::modules())->firstWhere('key', 'reports');

        return array_keys($reportsModule['permissions'] ?? []);
    }

    public static function legacyMapping(): array
    {
        return [
            'manage brands' => ['view brands', 'create brands', 'edit brands', 'delete brands'],
            'manage locations' => ['view locations', 'create locations', 'edit locations', 'delete locations'],
            'manage vehicles' => ['view vehicles', 'create vehicles', 'edit vehicles', 'delete vehicles'],
            'manage purchases' => ['view purchases', 'create purchases', 'edit purchases', 'delete purchases'],
            'manage sales' => ['view sales', 'create sales', 'edit sales', 'delete sales', 'print sales invoice'],
            'view reports' => self::reportPermissionNames(),
            'manage business settings' => ['view business settings', 'edit business settings'],
            'manage users' => ['view users', 'create users', 'edit users', 'delete users'],
            'manage roles' => ['view roles', 'create roles', 'edit roles', 'delete roles'],
            'manage permissions' => ['view permissions', 'create permissions', 'edit permissions', 'delete permissions'],
            'manage profile' => ['view profile', 'edit profile', 'delete profile'],
        ];
    }

    public static function groupsForPermissions(Collection $permissions): array
    {
        $byName = $permissions->keyBy('name');
        $knownNames = [];
        $groups = [];

        foreach (self::modules() as $module) {
            $items = [];

            foreach ($module['permissions'] as $name => $label) {
                $knownNames[] = $name;

                if ($byName->has($name)) {
                    $items[] = [
                        'permission' => $byName->get($name),
                        'name' => $name,
                        'label' => $label,
                    ];
                }
            }

            if (! empty($items)) {
                $groups[] = [
                    'key' => $module['key'],
                    'label' => $module['label'],
                    'icon' => $module['icon'],
                    'items' => $items,
                ];
            }
        }

        $customItems = $permissions
            ->filter(fn ($permission) => ! in_array($permission->name, $knownNames, true))
            ->map(fn ($permission) => [
                'permission' => $permission,
                'name' => $permission->name,
                'label' => Str::headline($permission->name),
            ])
            ->values()
            ->all();

        if (! empty($customItems)) {
            $groups[] = [
                'key' => 'custom',
                'label' => 'Additional Permissions',
                'icon' => 'bi-key',
                'items' => $customItems,
            ];
        }

        return $groups;
    }
}
