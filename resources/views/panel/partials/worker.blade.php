@php $money = fn ($minor) => \App\Support\Money::format($minor, $currency); @endphp

<section class="wallet-hero rounded-4 p-4 mb-3">
    <div class="row g-4 align-items-end">
        <div class="col-lg-5">
            <div class="opacity-75">Available balance</div>
            <div class="display-6 fw-bold">{{ $money($available) }}</div>
        </div>
        <div class="col-6 col-lg-2"><div class="opacity-75 small">Pending</div><div class="fs-5 fw-bold">{{ $money($pending) }}</div></div>
        <div class="col-6 col-lg-2"><div class="opacity-75 small">Total earned</div><div class="fs-5 fw-bold">{{ $money($earned) }}</div></div>
        <div class="col-lg-3 text-lg-end">
            <a class="btn btn-light" href="{{ route('withdrawals.index') }}"><i data-lucide="send"></i> Withdraw</a>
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
        <div class="card rounded-4 mb-3"><div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <h2 class="h5 fw-bold mb-0">Jobs for you</h2>
                <a href="{{ route('jobs.browse') }}">Browse all {{ $openCount }}</a>
            </div>
            @forelse ($openJobs as $job)
                <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-top">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate"><a class="text-reset text-decoration-none" href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></div>
                        <small class="text-secondary">{{ $job->category->name }} · {{ $job->slots_total - $job->slots_taken }} places left</small>
                    </div>
                    <span class="fw-bold text-success text-nowrap">{{ \App\Support\Money::format($job->reward_minor, $job->currency_code) }}</span>
                </div>
            @empty
                <p class="text-secondary border-top pt-3 mb-0">No open jobs right now. New jobs will appear here.</p>
            @endforelse
        </div></div>

        <div class="card rounded-4"><div class="card-body">
            <h2 class="h5 fw-bold">Recent activity</h2>
            @forelse ($activity as $submission)
                <div class="d-flex justify-content-between gap-3 py-2 border-top">
                    <div class="min-w-0"><div class="text-truncate">{{ $submission->job->title }}</div><small class="text-secondary">{{ $submission->updated_at->diffForHumans() }}</small></div>
                    <span class="badge text-bg-light align-self-center">{{ str_replace('_', ' ', $submission->status->value) }}</span>
                </div>
            @empty
                <p class="text-secondary border-top pt-3 mb-0">Your submitted work will show here.</p>
            @endforelse
        </div></div>
    </div>

    <div class="col-xl-4">
        <div class="card rounded-4 mb-3"><div class="card-body">
            <h2 class="h5 fw-bold">Invite &amp; grow</h2>
            <p class="text-secondary small mb-2">You have invited {{ $myReferrals }} {{ $myReferrals === 1 ? 'person' : 'people' }}.</p>
            <div class="input-group">
                <input class="form-control" readonly aria-label="Your referral link" value="{{ route('register', ['ref' => $user->referral_code]) }}">
                <button class="btn btn-primary" type="button" data-copy="{{ route('register', ['ref' => $user->referral_code]) }}">Copy</button>
            </div>
        </div></div>

        <div class="card rounded-4"><div class="card-body">
            <h2 class="h5 fw-bold">Top referrers <small class="text-secondary fw-normal fs-6">· 1 year</small></h2>
            @forelse ($referrers as $rank => $row)
                <div class="d-flex align-items-center gap-3 py-2 border-top">
                    <span class="rank rank-{{ $rank + 1 }}">{{ $rank + 1 }}</span>
                    <span class="flex-grow-1 text-truncate">{{ \Illuminate\Support\Str::before($row->referrer->name.' ', ' ') }}</span>
                    <span class="fw-bold">{{ number_format($row->total) }}</span>
                </div>
            @empty
                <p class="text-secondary border-top pt-3 mb-0">No referrals yet. Be the first.</p>
            @endforelse
        </div></div>
    </div>
</div>
