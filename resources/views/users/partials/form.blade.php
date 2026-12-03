@php
    $selectedLocationIds = collect($selectedLocationIds ?? [])->map(fn ($id) => (string) $id)->all();
    $selectedDefaultLocationId = (string) ($selectedDefaultLocationId ?? '');
@endphp

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">User Information</h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="role" class="form-label">Primary Role</label>
                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                    <option value="">Select role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected((string) $selectedRole === (string) $role->name)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="password" class="form-label">Password {{ $user->exists ? '(Leave blank to keep current password)' : '' }}</label>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>

            <div class="col-md-6">
                <label for="location_ids" class="form-label">Assigned Locations</label>
                <select
                    id="location_ids"
                    name="location_ids[]"
                    class="form-select @error('location_ids') is-invalid @enderror @error('location_ids.*') is-invalid @enderror"
                    multiple
                    size="{{ min(max($locations->count(), 3), 6) }}"
                    required
                >
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected(in_array((string) $location->id, $selectedLocationIds, true))>
                            {{ $location->display_name }}
                        </option>
                    @endforeach
                </select>
                @error('location_ids')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @error('location_ids.*')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Hold Ctrl or Cmd to select multiple locations.</div>
            </div>

            <div class="col-md-6">
                <label for="default_location_id" class="form-label">Default Location</label>
                <select id="default_location_id" name="default_location_id" class="form-select @error('default_location_id') is-invalid @enderror" required>
                    <option value="">Select default location</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($selectedDefaultLocationId === (string) $location->id)>
                            {{ $location->display_name }}
                        </option>
                    @endforeach
                </select>
                @error('default_location_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr>

        @include('partials.permission-matrix', [
            'matrixId' => 'user-permission-matrix',
            'matrixTitle' => 'Extra Direct Permissions (Optional)',
            'matrixSubtitle' => 'Items marked "Via Role" are already granted by the selected role. Check additional permissions here to grant them directly to this user.',
            'permissionGroups' => $permissionGroups,
            'selectedPermissions' => $selectedPermissions,
            'roleSelectId' => 'role',
            'rolePermissionsMap' => $rolePermissionsMap,
        ])
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>{{ $submitLabel }}
        </button>
    </div>
</div>
