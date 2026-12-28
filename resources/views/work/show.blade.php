@extends('layouts.app')
@section('title', 'My work')

@section('content')
@php $status = $submission->status->value; @endphp
<div class="card rounded-4 mx-auto" style="max-width: 46rem"><div class="card-body p-4">
    <h1 class="h4 fw-bold">{{ $submission->job->title }}</h1>
    <p><span class="count-pill">{{ str_replace('_', ' ', $status) }}</span> <strong class="ms-2">{{ \App\Support\Money::format($submission->job->reward_minor, $submission->job->currency_code) }}</strong></p>
    <div class="instructions rounded-3 p-3 mb-3">{!! \App\Support\Text::linkify($submission->job->instructions) !!}</div>

    @include('work.proof')

    @if (in_array($status, ['claimed', 'revision_requested']))
        <div class="alert alert-info">Send before {{ $submission->claim_expires_at->diffForHumans() }}.</div>
        <form method="POST" action="{{ route('work.submit', $submission) }}" enctype="multipart/form-data">
            @csrf
            @foreach ($submission->job->requirements as $r)
                <label class="form-label" for="r{{ $r->id }}">{{ $r->label }}</label>
                @if ($r->type->value === 'text')
                    <textarea class="form-control mb-3" id="r{{ $r->id }}" name="text[{{ $r->id }}]" rows="3">{{ old('text.'.$r->id) }}</textarea>
                @else
                    <input class="form-control mb-3" id="r{{ $r->id }}" type="file" name="files[{{ $r->id }}]">
                @endif
            @endforeach
            <button class="btn btn-primary">Submit work</button>
        </form>
    @endif

    @if ($submission->dispute)
        <div class="alert alert-secondary mt-3">Dispute: {{ $submission->dispute->status->value }}. {{ $submission->dispute->resolution_note }}</div>
    @elseif ($status === 'rejected' && $submission->claim_expires_at?->isFuture())
        <form class="mt-3" method="POST" action="{{ route('work.dispute', $submission) }}">
            @csrf
            <label class="form-label" for="reason">Think this is unfair? Tell the admin why.</label>
            <textarea class="form-control mb-2" id="reason" name="reason" required></textarea>
            <button class="btn btn-outline-danger">Open a dispute</button>
        </form>
    @endif
</div></div>
@endsection
