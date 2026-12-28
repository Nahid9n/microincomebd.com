@extends('layouts.app')
@section('title', 'My work')

@section('content')
<h1 class="h3 fw-bold mb-3">My work</h1>
@forelse ($submissions as $submission)
    <a class="job-card" href="{{ route('work.show', $submission) }}">
        <span class="job-icon"><i data-lucide="list-checks"></i></span>
        <span><span class="job-title">{{ $submission->job->title }}</span><span class="job-meta"><span>{{ $submission->updated_at->diffForHumans() }}</span><span>{{ str_replace('_', ' ', $submission->status->value) }}</span></span></span>
        <span class="job-reward">{{ \App\Support\Money::format($submission->job->reward_minor, $submission->job->currency_code) }}</span>
    </a>
@empty
    <div class="card rounded-4"><div class="card-body text-center text-secondary py-5">You have not taken a job yet.</div></div>
@endforelse
<div class="mt-3">{{ $submissions->links() }}</div>
@endsection
