@extends('layouts.auth')
@section('title', 'Choose a new password')

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
    <label class="form-label" for="password">New password</label>
    <input class="form-control mb-3" type="password" id="password" name="password" autocomplete="new-password" required>
    <label class="form-label" for="password_confirmation">Confirm password</label>
    <input class="form-control mb-4" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    <button class="btn btn-primary w-100">Save password</button>
</form>
@endsection
