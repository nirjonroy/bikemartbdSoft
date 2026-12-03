<?php

namespace App\Http\Controllers;

use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    public function index()
    {
        return view('roles.index', [
            'businessSetting' => $this->getBusinessSetting(),
            'roles' => Role::query()
                ->withCount(['permissions', 'users'])
                ->orderBy('name')
                ->paginate(12),
        ]);
    }

    public function create()
    {
        return view('roles.create', $this->formViewData([
            'role' => new Role(),
            'selectedPermissions' => old('permissions', []),
        ]));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return $this->redirectAfterSave([
            ['permission' => 'edit roles', 'route' => 'roles.edit', 'params' => $role],
            ['permission' => 'view roles', 'route' => 'roles.index'],
            ['permission' => 'create roles', 'route' => 'roles.create'],
        ], 'Role created successfully.');
    }

    public function edit(Role $role)
    {
        $role->load('permissions');

        return view('roles.edit', $this->formViewData([
            'role' => $role,
            'selectedPermissions' => old('permissions', $role->permissions->pluck('name')->all()),
        ]));
    }

    public function update(Request $request, Role $role)
    {
        $validated = $this->validatedData($request, $role);

        if ($role->name === 'super-admin' && $validated['name'] !== 'super-admin') {
            return redirect()
                ->route('roles.edit', $role)
                ->withInput()
                ->withErrors(['name' => 'The super-admin role cannot be renamed.']);
        }

        $role->update([
            'name' => $validated['name'],
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return $this->redirectAfterSave([
            ['permission' => 'edit roles', 'route' => 'roles.edit', 'params' => $role],
            ['permission' => 'view roles', 'route' => 'roles.index'],
        ], 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'super-admin') {
            return redirect()
                ->route('roles.index')
                ->withErrors(['role' => 'The super-admin role cannot be deleted.']);
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route('roles.index')
                ->withErrors(['role' => 'This role is currently assigned to one or more users and cannot be deleted.']);
        }

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('status', 'Role deleted successfully.');
    }

    private function formViewData(array $overrides = []): array
    {
        $permissions = Permission::query()->orderBy('name')->get();

        return array_merge([
            'businessSetting' => $this->getBusinessSetting(),
            'permissions' => $permissions,
            'permissionGroups' => PermissionCatalog::groupsForPermissions($permissions),
        ], $overrides);
    }

    private function validatedData(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
    }
}
