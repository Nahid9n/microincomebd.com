@extends('layouts.app')
@section('title', 'Browse jobs')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <div class="eyebrow">Opportunities</div>
        <h1 class="h3 fw-bold mb-0">Available jobs</h1>
    </div>
    <div class="d-flex gap-2">
        <span class="count-pill"><strong>{{ $jobs->total() }}</strong> open</span>
        <span class="count-pill"><strong>{{ $activeFilters }}</strong> filters</span>
    </div>
</div>

<form class="card rounded-4 mb-3" method="GET">
    <div class="card-body row g-2">
        <div class="col-lg-3"><input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search jobs" aria-label="Search jobs"></div>
        <div class="col-6 col-lg-2">
            <select class="form-select" name="category" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <select class="form-select" name="country" aria-label="Country">
                <option value="">Anywhere</option>
                @foreach ($countries as $country)
                    <option value="{{ $country->iso2 }}" @selected(($filters['country'] ?? '') === $country->iso2)>{{ $country->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2"><input class="form-control" name="min" value="{{ $filters['min'] ?? '' }}" inputmode="decimal" placeholder="Min reward" aria-label="Minimum reward"></div>
        <div class="col-6 col-lg-2">
            <select class="form-select" name="sort" aria-label="Sort">
                @foreach (['latest' => 'Latest', 'reward' => 'Highest reward', 'ending' => 'Ending soon'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'latest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-1"><button class="btn btn-primary w-100">Go</button></div>
    </div>
</form>

@forelse ($jobs as $job)
    <a class="job-card" href="{{ route('jobs.show', $job) }}" data-job>
        <span class="job-icon"><i data-lucide="{{ $job->iconName() }}"></i></span>
        <span class="job-main">
            <span class="job-title">{{ $job->title }}</span>
            <span class="job-meta">
                <span>{{ $job->category->name }}</span>
                <span><i data-lucide="map-pin"></i>{{ $job->countriesLabel() }}</span>
                <span><i data-lucide="clock"></i>{{ $job->timeLeft() }}</span>
            </span>
        </span>
        <span class="job-client"><span class="avatar">{{ mb_substr($job->client->name, 0, 1) }}</span><span class="text-truncate">{{ \Illuminate\Support\Str::before($job->client->name.' ', ' ') }}</span></span>
        <span class="job-progress">
            <span class="d-flex justify-content-between small"><span>{{ $job->slots_taken }}/{{ $job->slots_total }}</span><strong>{{ $job->slotsLeft() }} left</strong></span>
            <span class="progress"><span class="progress-bar" style="width: {{ $job->progress() }}%"></span></span>
        </span>
        <span class="job-reward">{{ \App\Support\Money::format($job->reward_minor, $job->currency_code) }}</span>
    </a>
@empty
    <div class="card rounded-4"><div class="card-body text-center text-secondary py-5">No jobs match. Try fewer filters.</div></div>
@endforelse

<div class="mt-3">{{ $jobs->links() }}</div>

<div class="offcanvas offcanvas-end job-drawer" tabindex="-1" id="jobDrawer" aria-label="Job details">
    <div class="offcanvas-header border-bottom">
        <span class="fw-bold">Job details</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body" data-drawer-body></div>
</div>
@endsection
