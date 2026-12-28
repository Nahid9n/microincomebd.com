@php $money = fn ($minor) => \App\Support\Money::format($minor, $currency); @endphp

<section class="wallet-hero rounded-4 p-4 mb-3">
    <div class="row g-4 align-items-end">
        <div class="col-lg-5">
            <div class="opacity-75">Deposit balance</div>
            <div class="display-6 fw-bold">{{ $money($available) }}</div>
        </div>
        <div class="col-6 col-lg-2"><div class="opacity-75 small">Total deposited</div><div class="fs-5 fw-bold">{{ $money($deposited) }}</div></div>
        <div class="col-6 col-lg-2"><div class="opacity-75 small">Total spent</div><div class="fs-5 fw-bold">{{ $money($spent) }}</div></div>
        <div class="col-lg-3 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
            @can('jobs.create')
                <a class="btn btn-light" href="{{ route('client.jobs.create') }}"><i data-lucide="file-plus"></i> Post a job</a>
            @endcan
            <a class="btn btn-outline-light" href="{{ route('client.deposits.index') }}">Deposit</a>
        </div>
    </div>
</section>

<div class="row g-3 mb-3">
    @foreach ($pipeline as [$label, $icon, $tone, $count])
        <div class="col-6 col-lg-3">
            <div class="card rounded-4 h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis"><i data-lucide="{{ $icon }}"></i></span>
                <div><div class="fs-4 fw-bold lh-1">{{ $count }}</div><small class="text-secondary">{{ $label }}</small></div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card rounded-4"><div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <h2 class="h5 fw-bold mb-0">Your latest jobs</h2>
                <a href="{{ route('client.jobs.index') }}">View all</a>
            </div>
            @forelse ($recentJobs as $job)
                <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-top">
                    <div class="min-w-0"><div class="fw-semibold text-truncate">{{ $job->title }}</div><small class="text-secondary">{{ $job->category->name }} · {{ $job->slots_total }} workers</small></div>
                    <span class="badge text-bg-light">{{ str_replace('_', ' ', $job->status->value) }}</span>
                </div>
            @empty
                <p class="text-secondary border-top pt-3 mb-0">You have not created a job yet.</p>
            @endforelse
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card rounded-4"><div class="card-body">
            <h2 class="h5 fw-bold">Job categories</h2>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <span class="badge rounded-pill text-bg-light border fw-normal">{{ $category->name }}</span>
                @endforeach
            </div>
        </div></div>
    </div>
</div>
