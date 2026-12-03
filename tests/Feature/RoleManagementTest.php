<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_super_admin_can_create_update_and_delete_roles()
    {
        $admin = $this->createUserWithRole();

        $storeResponse = $this->actingAs($admin)->post(route('roles.store'), [
            'name' => 'inventory-manager',
            'permissions' => ['view brands', 'create brands', 'view purchases', 'create purchases'],
        ]);

        $role = Role::where('name', 'inventory-manager')->first();

        $storeResponse->assertRedirect(route('roles.edit', $role));
        $this->assertTrue($role->hasPermissionTo('view brands'));
        $this->assertTrue($role->hasPermissionTo('create purchases'));

        $updateResponse = $this->actingAs($admin)->put(route('roles.update', $role), [
            'name' => 'inventory-lead',
            'permissions' => ['view brands', 'view sales', 'create sales'],
        ]);

        $updateResponse->assertRedirect(route('roles.edit', $role));

        $role->refresh();
        $this->assertSame('inventory-lead', $role->name);
        $this->assertTrue($role->hasPermissionTo('create sales'));
        $this->assertFalse($role->hasPermissionTo('delete sales'));

        $deleteResponse = $this->actingAs($admin)->delete(route('roles.destroy', $role));

        $deleteResponse->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_can_be_created_with_zero_permissions_and_super_admin_is_protected()
    {
        $admin = $this->createUserWithRole();

        $this->actingAs($admin)->post(route('roles.store'), [
            'name' => 'viewer-only',
        ])->assertRedirect();

        $viewerRole = Role::where('name', 'viewer-only')->first();
        $this->assertNotNull($viewerRole);
        $this->assertCount(0, $viewerRole->permissions);

        $superAdminRole = Role::where('name', 'super-admin')->first();
        $this->actingAs($admin)
            ->delete(route('roles.destroy', $superAdminRole))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors('role');
    }

    public function test_role_form_displays_all_sidebar_module_names()
    {
        $admin = $this->createUserWithRole();

        $response = $this->actingAs($admin)->get(route('roles.create'));

        $response->assertOk();

        foreach ([
            'Brands',
            'Locations',
            'Dashboard',
            'Purchases',
            'Sales',
            'Expenses',
            'Reports',
            'Business Information',
            'Users',
            'Roles',
            'Permissions',
            'Profile',
            'Purchase & Sale',
            'Monthly Purchase Report',
            'Monthly Sell Report',
            'Print Invoice',
        ] as $sidebarLabel) {
            $response->assertSee($sidebarLabel);
        }
    }

    public function test_users_without_view_roles_permission_cannot_access_role_management()
    {
        $manager = $this->createUserWithRole('manager');

        $this->actingAs($manager)
            ->get(route('roles.index'))
            ->assertForbidden();
    }
}
