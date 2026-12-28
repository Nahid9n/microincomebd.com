@extends('layouts.base')

@section('body')
<main class="auth-shell d-flex align-items-center justify-content-center p-3">
    <div class="auth-card w-100">
        <div class="d-flex align-items-center justify-content-center gap-2 mb-4">
            <span class="brand-mark">{{ mb_substr(config('marketplace.name'), 0, 1) }}</span>
            <span class="fs-4 fw-bold">{{ config('marketplace.name') }}</span>
        </div>
        <div class="card rounded-4">
            <div class="card-body p-4 p-sm-5">
                <h1 class="h4 fw-bold mb-1">@yield('title')</h1>
                <p class="text-secondary mb-4">@yield('subtitle')</p>
                @include('partials.alerts')
                @yield('content')
            </div>
        </div>
        <p class="text-center text-secondary mt-3 mb-0">@yield('footer')</p>
    </div>
</main>
@endsection
