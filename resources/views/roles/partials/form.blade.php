<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Role Information</h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Role Name</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $role->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr>

        @include('partials.permission-matrix', [
            'matrixId' => 'role-permission-matrix',
            'matrixTitle' => 'Module & Action Permissions',
            'matrixSubtitle' => 'Choose exactly what this role can view, create, edit, delete, or print.',
            'permissionGroups' => $permissionGroups,
            'selectedPermissions' => $selectedPermissions,
        ])
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>{{ $submitLabel }}
        </button>
    </div>
</div>
