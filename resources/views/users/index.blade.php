@extends('layouts.admin')

@section('title', 'Users | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'Users')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Users</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">System Users</h3>
            @can('create users')
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>New User
                </a>
            @endcan
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Default Location</th>
                            <th>Assigned Locations</th>
                            <th>Joined</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $user->name }}</div>
                                    <div class="small text-muted">{{ $user->id === auth()->id() ? 'Current user' : 'Staff account' }}</div>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @forelse ($user->roles as $role)
                                        <span class="badge text-bg-primary">{{ $role->name }}</span>
                                    @empty
                                        <span class="badge text-bg-secondary">No role</span>
                                    @endforelse
                                    @if ($user->permissions->isNotEmpty())
                                        <span class="badge text-bg-info">+{{ $user->permissions->count() }} direct</span>
                                    @endif
                                </td>
                                <td>{{ $user->defaultLocation?->display_name ?: 'Not set' }}</td>
                                <td>
                                    @forelse ($user->locations as $location)
                                        <span class="badge text-bg-light border">{{ $location->display_name }}</span>
                                    @empty
                                        <span class="badge text-bg-secondary">No location</span>
                                    @endforelse
                                </td>
                                <td>{{ $user->created_at?->format('d M Y') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @can('edit users')
                                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        @endcan
                                        @can('delete users')
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($user->id === auth()->id())>Delete</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted mb-3">No users found.</div>
                                    @can('create users')
                                        <a href="{{ route('users.create') }}" class="btn btn-primary">Create the first user</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($users->hasPages())
            <div class="card-footer clearfix">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
