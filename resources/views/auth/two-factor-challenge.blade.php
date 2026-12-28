@extends('layouts.auth')
@section('title', 'Two-factor check')
@section('subtitle', 'Enter the code from your authenticator app, or a recovery code.')

@section('content')
<form method="POST" action="{{ route('two-factor.challenge') }}">
    @csrf
    <label class="form-label" for="code">Code</label>
    <input class="form-control mb-4" id="code" name="code" autocomplete="one-time-code" required autofocus>
    <button class="btn btn-primary w-100">Verify</button>
</form>
@endsection

@section('footer')
    <a href="{{ route('login') }}">Start again</a>
@endsection
