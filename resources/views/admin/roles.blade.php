@extends('layouts.app')
@section('title', 'Roles & permissions')

@section('content')
<h1 class="h3 fw-bold mb-1">Roles &amp; permissions</h1>
<p class="text-secondary">The super admin role is fixed and is not listed.</p>

@foreach ($roles as $role)
    <form class="card rounded-4 mb-3" method="POST" action="{{ route('admin.roles.update', $role) }}">
        @csrf @method('PUT')
        <div class="card-body">
            <h2 class="h5 fw-bold">{{ $role->name }}</h2>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-2 mb-3">
                @foreach (\App\Http\Controllers\Admin\RoleController::allowedFor($role->name) as $permission)
                    <div class="col form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}" id="{{ $role->id }}-{{ $permission }}" @checked($role->permissions->contains('name', $permission))>
                        <label class="form-check-label" for="{{ $role->id }}-{{ $permission }}">{{ $permission }}</label>
                    </div>
                @endforeach
            </div>
            <button class="btn btn-primary btn-sm">Save</button>
        </div>
    </form>
@endforeach
@endsection
