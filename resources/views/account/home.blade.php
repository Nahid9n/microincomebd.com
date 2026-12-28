@extends('layouts.app')
@section('title', 'Home')

@section('content')
<div class="card rounded-4">
    <div class="card-body p-4">
        <p class="text-secondary mb-1">{{ ['worker.home' => 'Worker account', 'client.home' => 'Client account', 'admin.home' => 'Staff account'][$area] }}</p>
        <h1 class="h3 fw-bold">Hello, {{ $user->name }}</h1>

        @if ($user->status === \App\Enums\UserStatus::Suspended)
            <div class="alert alert-warning mt-3 mb-0">Your account is suspended. You cannot post, work or withdraw.</div>
        @elseif (! $user->isStaff())
            <div class="d-flex flex-wrap gap-2 mt-3">
                @foreach (['worker' => 'work', 'client' => 'hire'] as $role => $verb)
                    @if ($user->hasRole($role))
                        <a class="btn btn-outline-secondary" href="{{ route($role.'.home') }}">{{ ucfirst($role) }} area</a>
                    @else
                        <form method="POST" action="{{ route('account.role') }}">
                            @csrf
                            <input type="hidden" name="role" value="{{ $role }}">
                            <button class="btn btn-primary">I also want to {{ $verb }}</button>
                        </form>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
