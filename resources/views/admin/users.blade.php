@extends('layouts.app')
@section('title', 'Users')

@section('content')
<h1 class="h3 fw-bold mb-3">Users</h1>

<form class="row g-2 mb-3" method="GET">
    <div class="col-md-5"><input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email" aria-label="Search"></div>
    <div class="col-6 col-md-3">
        <select class="form-select" name="role" aria-label="Role">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select class="form-select" name="status" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Enums\UserStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
</form>

<div class="card rounded-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>User</th><th>Roles</th><th>Status</th><th>Change status</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><div class="fw-semibold">{{ $user->name }}</div><small class="text-secondary">{{ $user->email }}</small></td>
                        <td>{{ $user->roles->pluck('name')->implode(', ') }}</td>
                        <td><span class="badge text-bg-{{ ['active' => 'success', 'suspended' => 'warning', 'banned' => 'danger'][$user->status->value] }}">{{ $user->status->value }}</span></td>
                        <td>
                            @can('users.manage')
                                @if (! $user->is(auth()->user()) && ! $user->hasRole('super-admin'))
                                    <form class="d-flex gap-2" method="POST" action="{{ route('admin.users.status', $user) }}" data-confirm="Change status of this user?">
                                        @csrf @method('PATCH')
                                        <select class="form-select form-select-sm w-auto" name="status" aria-label="New status">
                                            @foreach (\App\Enums\UserStatus::cases() as $status)
                                                <option value="{{ $status->value }}" @selected($user->status === $status)>{{ $status->name }}</option>
                                            @endforeach
                                        </select>
                                        <input class="form-control form-control-sm" name="reason" placeholder="Reason" aria-label="Reason" required>
                                        <button class="btn btn-sm btn-outline-secondary">Save</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">No users match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
