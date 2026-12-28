<div class="d-flex gap-3 align-items-start mb-3">
    <span class="job-icon"><i data-lucide="{{ $job->iconName() }}"></i></span>
    <div>
        <h2 class="h5 fw-bold mb-1">{{ $job->title }}</h2>
        <div class="text-secondary small">{{ $job->category->name }} · {{ $job->countriesLabel() }}</div>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6"><div class="fact fact-reward"><small>You earn</small><strong>{{ \App\Support\Money::format($job->reward_minor, $job->currency_code) }}</strong></div></div>
    <div class="col-6"><div class="fact"><small>Workers</small><strong>{{ $job->slots_taken }} / {{ $job->slots_total }}</strong></div></div>
    <div class="col-6"><div class="fact"><small>Time left</small><strong>{{ $job->timeLeft() }}</strong></div></div>
    <div class="col-6"><div class="fact"><small>Time to finish</small><strong>{{ $job->claim_minutes }} min</strong></div></div>
</div>

<div class="d-flex justify-content-between small mb-1"><span>Places filled</span><strong>{{ $job->progress() }}%</strong></div>
<div class="progress mb-4"><div class="progress-bar" style="width: {{ $job->progress() }}%"></div></div>

<h3 class="h6 fw-bold">Posted by</h3>
<div class="d-flex align-items-center gap-3 border rounded-3 p-3 mb-4">
    <span class="avatar">{{ mb_substr($job->client->name, 0, 1) }}</span>
    <div>
        <div class="fw-semibold">{{ \Illuminate\Support\Str::before($job->client->name.' ', ' ') }}</div>
        <small class="text-secondary">Member since {{ $job->client->created_at->format('M Y') }} · {{ $clientJobs }} jobs posted</small>
    </div>
</div>

<h3 class="h6 fw-bold">What to do</h3>
<div class="instructions rounded-3 p-3 mb-4">{!! \App\Support\Text::linkify($job->instructions) !!}</div>

<h3 class="h6 fw-bold">Proof you must send</h3>
<ol class="mb-4">
    @foreach ($job->requirements as $requirement)
        <li>{{ $requirement->label }} <span class="badge text-bg-light">{{ $requirement->type->value }}</span></li>
    @endforeach
</ol>

<div class="drawer-actions d-flex gap-2">
    <form class="flex-grow-1" method="POST" action="{{ route('jobs.claim', $job) }}">
        @csrf
        <button class="btn btn-primary w-100"><i data-lucide="send"></i> Take this job</button>
    </form>
    <a class="btn btn-outline-secondary" href="{{ route('jobs.show', $job) }}"><i data-lucide="external-link"></i> Full page</a>
</div>
