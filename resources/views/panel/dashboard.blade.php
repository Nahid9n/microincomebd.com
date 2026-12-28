@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Assalamu alaikum, {{ $user->name }}</h1>
        <div class="text-secondary">{{ $mode === 'worker' ? 'Your earnings and tasks at a glance.' : 'Your jobs and spending at a glance.' }}</div>
    </div>
    <div class="mode-switch d-flex gap-1">
        @foreach (['worker' => 'Freelancer', 'client' => 'Client'] as $role => $label)
            @if ($user->hasRole($role))
                <a class="btn btn-sm {{ $mode === $role ? 'btn-primary' : 'btn-light' }}" href="{{ route('home', ['as' => $role]) }}">{{ $label }}</a>
            @else
                <form method="POST" action="{{ route('account.role') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $role }}">
                    <button class="btn btn-sm btn-light">+ {{ $label }}</button>
                </form>
            @endif
        @endforeach
    </div>
</div>

@if ($user->status === \App\Enums\UserStatus::Suspended)
    <div class="alert alert-warning">Your account is suspended. You cannot post, work or withdraw.</div>
@endif

@include('panel.partials.'.$mode)
@endsection
