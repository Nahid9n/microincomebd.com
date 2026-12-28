@extends('layouts.base')

@php
    $u = auth()->user();
    // section => [url, active, label, icon, visible]
    $item = fn ($route, $label, $icon, $visible = true) => [route($route), request()->routeIs($route), $label, $icon, $visible];
    $menu = [
        'Main' => [
            $item('home', 'Dashboard', 'layout-dashboard'),
            $item('wallet', 'Wallet history', 'wallet', ! $u->isStaff()),
        ],
        'Work' => [
            $item('jobs.browse', 'Browse jobs', 'search', $u->can('jobs.claim')),
            $item('work.index', 'My work', 'list-checks', $u->can('submissions.create')),
            $item('withdrawals.index', 'Withdraw', 'banknote', $u->can('withdrawals.request')),
        ],
        'Hire' => [
            $item('client.jobs.create', 'Post a job', 'circle-plus', $u->can('jobs.create')),
            $item('client.jobs.index', 'My jobs', 'briefcase', $u->can('jobs.create')),
            $item('client.review.index', 'Review work', 'clipboard-check', $u->can('submissions.review')),
            $item('client.deposits.index', 'Deposit', 'credit-card', $u->can('deposits.create')),
        ],
        'Manage' => [
            $item('admin.moderation', 'Job approval', 'clipboard-check', $u->can('jobs.moderate')),
            $item('admin.deposits', 'Deposits', 'credit-card', $u->can('deposits.approve')),
            $item('admin.withdrawals', 'Withdrawals', 'banknote', $u->can('withdrawals.approve')),
            $item('admin.disputes', 'Disputes', 'gavel', $u->can('disputes.resolve')),
            $item('admin.users', 'Users', 'users', $u->can('users.view')),
            $item('admin.categories', 'Categories', 'tags', $u->can('categories.manage')),
            $item('admin.gateways', 'Payment accounts', 'wallet', $u->can('gateways.manage')),
            $item('admin.roles', 'Roles & permissions', 'shield-check', $u->can('roles.manage')),
            $item('admin.commission', 'Commission', 'percent', $u->can('commission.manage')),
        ],
        'Account' => [$item('account.edit', 'Profile & password', 'user-cog')],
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
        <nav class="nav flex-column gap-1 px-2 pb-3">
            @foreach ($menu as $section => $items)
                @if (collect($items)->contains(fn ($i) => $i[4]))
                    <div class="nav-section">{{ $section }}</div>
                    @foreach ($items as [$url, $active, $label, $icon, $visible])
                        @if ($visible)
                            <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ $url }}" @if ($active) aria-current="page" @endif>
                                <i data-lucide="{{ $icon }}"></i>{{ $label }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="nav-link w-100 border-0 bg-transparent"><i data-lucide="log-out"></i>Log out</button>
            </form>
        </nav>
    </aside>

    <div class="flex-grow-1 min-w-0">
        <header class="topbar px-3 px-lg-4 py-2 d-flex align-items-center gap-3">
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
