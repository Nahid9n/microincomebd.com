@extends('layouts.base')

@php
    // [route, label, icon, visible]
    $menu = [
        ['home', 'Dashboard', 'layout-dashboard', true],
        ['jobs.browse', 'Browse jobs', 'search', auth()->user()->can('jobs.claim')],
        ['work.index', 'My work', 'list-checks', auth()->user()->can('submissions.create')],
        ['withdrawals.index', 'Withdraw', 'banknote', auth()->user()->can('withdrawals.request')],
        ['client.jobs.index', 'My jobs', 'briefcase', auth()->user()->can('jobs.create')],
        ['client.review.index', 'Review work', 'clipboard-check', auth()->user()->can('submissions.review')],
        ['client.deposits.index', 'Deposit', 'credit-card', auth()->user()->can('deposits.create')],
        ['wallet', 'Wallet history', 'wallet', ! auth()->user()->isStaff()],
        ['admin.moderation', 'Job approval', 'clipboard-check', auth()->user()->can('jobs.moderate')],
        ['admin.deposits', 'Deposits', 'credit-card', auth()->user()->can('deposits.approve')],
        ['admin.withdrawals', 'Withdrawals', 'banknote', auth()->user()->can('withdrawals.approve')],
        ['admin.disputes', 'Disputes', 'gavel', auth()->user()->can('disputes.resolve')],
        ['admin.users', 'Users', 'users', auth()->user()->can('users.view')],
        ['admin.categories', 'Categories', 'tags', auth()->user()->can('categories.manage')],
        ['admin.gateways', 'Payment accounts', 'wallet', auth()->user()->can('gateways.manage')],
        ['admin.roles', 'Roles & permissions', 'shield-check', auth()->user()->can('roles.manage')],
        ['admin.commission', 'Commission', 'percent', auth()->user()->can('commission.manage')],
    ];
@endphp

@section('body')
<div class="d-lg-flex min-vh-100">
    <aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar" aria-label="Menu">
        <div class="d-flex align-items-center justify-content-between p-3">
            <a class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold" href="{{ route('home') }}">
                <span class="brand-mark">M</span>{{ config('marketplace.name') }}
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
        </div>
        <nav class="nav flex-column gap-1 px-2">
            @foreach ($menu as [$route, $label, $icon, $visible])
                @if ($visible)
                    <a class="nav-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">
                        <i data-lucide="{{ $icon }}"></i>{{ $label }}
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>

    <div class="flex-grow-1 min-w-0">
        <header class="bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center gap-3">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
                <i data-lucide="menu"></i>
            </button>
            <div class="ms-auto text-end lh-sm">
                <div class="fw-semibold">{{ auth()->user()->name }}</div>
                <small class="text-secondary">{{ auth()->user()->getRoleNames()->implode(', ') }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-secondary btn-sm">Log out</button>
            </form>
        </header>
        <main class="p-3 p-lg-4">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>
@endsection
