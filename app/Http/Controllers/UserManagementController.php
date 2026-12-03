<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'businessSetting' => $this->getBusinessSetting(),
            'users' => User::query()
                ->with(['roles', 'permissions', 'locations', 'defaultLocation'])
                ->latest()
                ->paginate(12),
        ]);
    }

    public function create()
    {
        return view('users.create', $this->formViewData([
            'user' => new User(),
            'selectedRole' => old('role'),
            'selectedPermissions' => old('permissions', []),
        ]));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'default_location_id' => $validated['default_location_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->locations()->sync($validated['location_ids']);
            $user->syncRoles([$validated['role']]);
            $user->syncPermissions($validated['permissions'] ?? []);

            return $user;
        });

        return $this->redirectAfterSave([
            ['permission' => 'edit users', 'route' => 'users.edit', 'params' => $user],
            ['permission' => 'view users', 'route' => 'users.index'],
            ['permission' => 'create users', 'route' => 'users.create'],
        ], 'User created successfully.');
    }

    public function edit(User $user)
    {
        $user->load(['roles', 'permissions', 'locations', 'defaultLocation']);

        return view('users.edit', $this->formViewData([
            'user' => $user,
            'selectedRole' => old('role', $user->roles->first()?->name),
            'selectedPermissions' => old('permissions', $user->getDirectPermissions()->pluck('name')->all()),
        ]));
    }

    public function update(Request $request, User $user)
    {
        $validated = $this->validatedData($request, $user);

        if ($user->is(auth()->user())) {
            $newRole = Role::findByName($validated['role'], 'web');
            $directPermissions = $validated['permissions'] ?? [];

            if (! $newRole->hasPermissionTo('edit users') && ! in_array('edit users', $directPermissions, true)) {
                return redirect()
                    ->route('users.edit', $user)
                    ->withInput()
                    ->withErrors(['role' => 'You cannot remove user edit access from your own account.']);
            }
        }

        DB::transaction(function () use ($user, $validated) {
            $user->default_location_id = $validated['default_location_id'];
            $user->name = $validated['name'];
            $user->email = $validated['email'];

            if (! empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();
            $user->locations()->sync($validated['location_ids']);
            $user->syncRoles([$validated['role']]);
            $user->syncPermissions($validated['permissions'] ?? []);
        });

        if ($user->is(auth()->user()) && ! $this->isAllLocationsMode()) {
            $currentActiveId = $this->getActiveLocation()?->id;

            if (! $currentActiveId || ! in_array($currentActiveId, $validated['location_ids'], true)) {
                $this->setActiveLocation((int) $validated['default_location_id']);
            }
        }

        return $this->redirectAfterSave([
            ['permission' => 'edit users', 'route' => 'users.edit', 'params' => $user],
            ['permission' => 'view users', 'route' => 'users.index'],
        ], 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => 'You cannot delete the currently logged-in user.']);
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', 'User deleted successfully.');
    }

    private function formViewData(array $overrides = []): array
    {
        /** @var \App\Models\User $user */
        $user = $overrides['user'] ?? new User();
        $activeLocationId = $this->getActiveLocation()?->id;
        $roles = Role::query()->with('permissions')->orderBy('name')->get();
        $permissions = Permission::query()->orderBy('name')->get();

        return array_merge([
            'businessSetting' => $this->getBusinessSetting(),
            'roles' => $roles,
            'permissionGroups' => PermissionCatalog::groupsForPermissions($permissions),
            'rolePermissionsMap' => $roles
                ->mapWithKeys(fn (Role $role) => [$role->name => $role->permissions->pluck('name')->values()->all()])
                ->all(),
            'locations' => Location::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'selectedLocationIds' => old(
                'location_ids',
                $user->exists
                    ? $user->locations->pluck('id')->all()
                    : array_filter([$activeLocationId])
            ),
            'selectedDefaultLocationId' => old(
                'default_location_id',
                $user->default_location_id ?: $activeLocationId
            ),
        ], $overrides);
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        $passwordRules = $user
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => $passwordRules,
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
            'location_ids' => ['required', 'array', 'min:1'],
            'location_ids.*' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'default_location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ]);

        $locationIds = collect($validated['location_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (! in_array((int) $validated['default_location_id'], $locationIds, true)) {
            throw ValidationException::withMessages([
                'default_location_id' => 'Default location must be one of the assigned locations.',
            ]);
        }

        $validated['location_ids'] = $locationIds;

        return $validated;
    }
}
