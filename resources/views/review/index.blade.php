@extends('layouts.app')
@section('title', 'Review work')

@section('content')
<h1 class="h3 fw-bold mb-1">Review work</h1>
<p class="text-secondary">Work you do not review is approved automatically when the time ends.</p>
@forelse ($submissions as $submission)
    <a class="job-card" href="{{ route('client.review.show', $submission) }}">
        <span class="job-icon"><i data-lucide="clipboard-check"></i></span>
        <span><span class="job-title">{{ $submission->job->title }}</span><span class="job-meta"><span>{{ $submission->worker->name }}</span><span>Auto-approves {{ $submission->review_due_at->diffForHumans() }}</span></span></span>
        <span class="job-reward">{{ \App\Support\Money::format($submission->job->reward_minor, $submission->job->currency_code) }}</span>
    </a>
@empty
    <div class="card rounded-4"><div class="card-body text-center text-secondary py-5">Nothing to review.</div></div>
@endforelse
<div class="mt-3">{{ $submissions->links() }}</div>
@endsection
