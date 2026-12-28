@extends('layouts.auth')
@section('title', 'Check your email')
@section('subtitle', 'Open the link we sent you to verify your address.')

@section('content')
<form method="POST" action="{{ route('verification.send') }}" class="mb-2">
    @csrf
    <button class="btn btn-primary w-100">Send the link again</button>
</form>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="btn btn-link w-100">Log out</button>
</form>
@endsection
