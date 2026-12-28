@extends('layouts.auth')
@section('title', 'Log in')
@section('subtitle', 'Welcome back.')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <div class="d-flex justify-content-between mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label" for="remember">Remember me</label>
        </div>
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>
    <button class="btn btn-primary w-100">Log in</button>
</form>
@endsection

@section('footer')
    New here? <a href="{{ route('register') }}">Create an account</a>
@endsection
