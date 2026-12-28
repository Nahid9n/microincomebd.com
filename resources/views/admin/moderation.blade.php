@extends('layouts.app')
@section('title', 'Job approval')

@section('content')
<h1 class="h3 fw-bold mb-3">Job approval</h1>
@forelse ($jobs as $job)
    <form class="card rounded-4 mb-3" method="POST" action="{{ route('admin.moderation.decide', $job) }}">
        @csrf
        <div class="card-body">
            <h2 class="h5 fw-bold">{{ $job->title }}</h2>
            <p class="text-secondary">{{ $job->client->name }} · {{ $job->category->name }} · {{ $job->countriesLabel() }} · {{ \App\Support\Money::format($job->reward_minor, $job->currency_code) }} × {{ $job->slots_total }}</p>
            <div class="instructions rounded-3 p-3 mb-2">{!! \App\Support\Text::linkify($job->instructions) !!}</div>
            <ul>
                @foreach ($job->requirements as $r)
                    <li>{{ $r->label }} ({{ $r->type->value }})</li>
                @endforeach
            </ul>
            <input class="form-control mb-2" name="reason" placeholder="Reason, needed to reject" aria-label="Reason">
            <button class="btn btn-success" name="decision" value="approve">Approve</button>
            <button class="btn btn-outline-danger" name="decision" value="reject">Reject and refund</button>
        </div>
    </form>
@empty
    <div class="card rounded-4"><div class="card-body text-center text-secondary py-5">No jobs waiting.</div></div>
@endforelse
{{ $jobs->links() }}
@endsection
