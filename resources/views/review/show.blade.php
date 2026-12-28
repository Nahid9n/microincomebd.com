@extends('layouts.app')
@section('title', 'Review work')

@section('content')
<div class="card rounded-4 mx-auto" style="max-width: 46rem"><div class="card-body p-4">
    <h1 class="h4 fw-bold">{{ $submission->job->title }}</h1>
    <p class="text-secondary">By {{ $submission->worker->name }} · {{ str_replace('_', ' ', $submission->status->value) }}</p>
    @include('work.proof')
    @if ($submission->status->value === 'submitted')
        <form method="POST" action="{{ route('client.review.decide', $submission) }}">
            @csrf
            <label class="form-label" for="reason">Reason (needed to reject or ask for changes)</label>
            <textarea class="form-control mb-3" id="reason" name="reason">{{ old('reason') }}</textarea>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-success" name="decision" value="approve">Approve and pay</button>
                <button class="btn btn-outline-secondary" name="decision" value="revision">Ask for changes</button>
                <button class="btn btn-outline-danger" name="decision" value="reject">Reject</button>
            </div>
        </form>
    @endif
</div></div>
@endsection
