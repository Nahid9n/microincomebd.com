@extends('layouts.auth')
@section('title', 'Reset your password')
@section('subtitle', 'We will email you a reset link.')

@section('content')
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-4" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
    <button class="btn btn-primary w-100">Send reset link</button>
</form>
@endsection

@section('footer')
    <a href="{{ route('login') }}">Back to log in</a>
@endsection
