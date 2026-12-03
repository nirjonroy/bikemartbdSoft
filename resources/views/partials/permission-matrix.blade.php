@php
    $matrixId = $matrixId ?? 'permission-matrix';
    $selectedPermissions = collect($selectedPermissions ?? [])->all();
    $roleSelectId = $roleSelectId ?? null;
    $rolePermissionsMap = $rolePermissionsMap ?? [];
@endphp

<div id="{{ $matrixId }}" class="permission-matrix">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <div class="fw-semibold">{{ $matrixTitle ?? 'Permissions' }}</div>
            <div class="small text-muted">{{ $matrixSubtitle ?? 'Select the exact module actions allowed.' }}</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge text-bg-light border" data-selected-count>0 selected</span>
            <button type="button" class="btn btn-sm btn-outline-primary" data-select-all>Select All</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-clear-all>Clear All</button>
        </div>
    </div>

    @error('permissions')
        <div class="alert alert-danger py-2 small">{{ $message }}</div>
    @enderror
    @error('permissions.*')
        <div class="alert alert-danger py-2 small">{{ $message }}</div>
    @enderror

    @if (empty($permissionGroups))
        <div class="text-muted">No permissions available yet.</div>
    @else
        <div class="row g-3">
            @foreach ($permissionGroups as $group)
                <div class="col-xl-4 col-md-6">
                    <div class="card h-100 mb-0 border shadow-none" data-module-card="{{ $group['key'] }}">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold d-flex align-items-center gap-2">
                                <i class="bi {{ $group['icon'] }} text-primary"></i>
                                <span>{{ $group['label'] }}</span>
                            </span>
                            <div class="form-check mb-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="{{ $matrixId }}_group_{{ $group['key'] }}"
                                    data-group-toggle="{{ $group['key'] }}"
                                >
                                <label class="form-check-label small text-muted" for="{{ $matrixId }}_group_{{ $group['key'] }}">
                                    All
                                </label>
                            </div>
                        </div>
                        <div class="card-body py-2 px-3">
                            <div class="d-flex flex-column gap-2">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $permission = $item['permission'];
                                        $isChecked = in_array($item['name'], $selectedPermissions, true);
                                    @endphp
                                    <div class="form-check mb-0 d-flex align-items-start justify-content-between gap-2" data-permission-row="{{ $item['name'] }}">
                                        <div>
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $item['name'] }}"
                                                id="{{ $matrixId }}_perm_{{ $permission->id }}"
                                                data-group-item="{{ $group['key'] }}"
                                                @checked($isChecked)
                                            >
                                            <label class="form-check-label" for="{{ $matrixId }}_perm_{{ $permission->id }}">
                                                <span class="d-block fw-medium">{{ $item['label'] }}</span>
                                                <span class="small text-muted">{{ $item['name'] }}</span>
                                            </label>
                                        </div>
                                        @if ($roleSelectId)
                                            <span class="badge text-bg-info d-none mt-1" data-role-badge>Via Role</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
    <script>
        (() => {
            const matrix = document.getElementById(@json($matrixId));
            if (!matrix) {
                return;
            }

            const roleSelectId = @json($roleSelectId);
            const rolePermissionsMap = @json($rolePermissionsMap);
            const roleSelect = roleSelectId ? document.getElementById(roleSelectId) : null;
            const countBadge = matrix.querySelector('[data-selected-count]');
            const selectAllBtn = matrix.querySelector('[data-select-all]');
            const clearAllBtn = matrix.querySelector('[data-clear-all]');
            const groupToggles = [...matrix.querySelectorAll('[data-group-toggle]')];
            const itemCheckboxes = [...matrix.querySelectorAll('input[type="checkbox"][data-group-item]')];

            const updateGroupStates = () => {
                groupToggles.forEach((toggle) => {
                    const key = toggle.dataset.groupToggle;
                    const items = itemCheckboxes.filter((checkbox) => checkbox.dataset.groupItem === key);
                    const checkedCount = items.filter((checkbox) => checkbox.checked).length;

                    toggle.checked = items.length > 0 && checkedCount === items.length;
                    toggle.indeterminate = checkedCount > 0 && checkedCount < items.length;
                });

                if (countBadge) {
                    const totalChecked = itemCheckboxes.filter((checkbox) => checkbox.checked).length;
                    countBadge.textContent = `${totalChecked} selected`;
                }
            };

            const syncRoleHighlights = () => {
                if (!roleSelect) {
                    return;
                }

                const roleName = roleSelect.value || '';
                const inherited = new Set(rolePermissionsMap[roleName] || []);

                matrix.querySelectorAll('[data-permission-row]').forEach((row) => {
                    const permissionName = row.dataset.permissionRow;
                    const badge = row.querySelector('[data-role-badge]');
                    const isInherited = inherited.has(permissionName);

                    row.classList.toggle('bg-light', isInherited);
                    row.classList.toggle('rounded', isInherited);
                    row.classList.toggle('px-1', isInherited);

                    if (badge) {
                        badge.classList.toggle('d-none', !isInherited);
                    }
                });
            };

            groupToggles.forEach((toggle) => {
                toggle.addEventListener('change', () => {
                    const key = toggle.dataset.groupToggle;
                    itemCheckboxes
                        .filter((checkbox) => checkbox.dataset.groupItem === key)
                        .forEach((checkbox) => {
                            checkbox.checked = toggle.checked;
                        });
                    updateGroupStates();
                });
            });

            itemCheckboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', updateGroupStates);
            });

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', () => {
                    itemCheckboxes.forEach((checkbox) => {
                        checkbox.checked = true;
                    });
                    updateGroupStates();
                });
            }

            if (clearAllBtn) {
                clearAllBtn.addEventListener('click', () => {
                    itemCheckboxes.forEach((checkbox) => {
                        checkbox.checked = false;
                    });
                    updateGroupStates();
                });
            }

            if (roleSelect) {
                roleSelect.addEventListener('change', syncRoleHighlights);
            }

            updateGroupStates();
            syncRoleHighlights();
        })();
    </script>
@endpush
