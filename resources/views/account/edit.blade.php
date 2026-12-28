@extends('layouts.app')
@section('title', 'Profile & password')

@section('content')
<h1 class="h4 fw-bold mb-4">Profile &amp; password</h1>
<div class="row g-4">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('account.update') }}" class="card rounded-4"><div class="card-body p-4">
            @csrf @method('PUT')
            <h2 class="h6 fw-bold mb-3">Profile</h2>
                <label class="form-label" for="name">Name</label>
                <input class="form-control mb-3" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
            <p class="text-secondary">Email: {{ $user->email }}</p>
            <button class="btn btn-primary">Save profile</button>
        </div></form>
    </div>
    <div class="col-lg-6">
        <form method="POST" action="{{ route('account.password') }}" class="card rounded-4"><div class="card-body p-4">
            @csrf @method('PUT')
            <h2 class="h6 fw-bold mb-3">Change password</h2>
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control mb-3" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                <label class="form-label" for="password">New password</label>
                <input class="form-control mb-3" type="password" id="password" name="password" autocomplete="new-password" required>
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input class="form-control mb-3" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            <button class="btn btn-primary">Change password</button>
        </div></form>
    </div>
</div>
@endsection
