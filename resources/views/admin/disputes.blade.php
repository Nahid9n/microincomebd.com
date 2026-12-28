@extends('layouts.app')
@section('title', 'Disputes')

@section('content')
<h1 class="h3 fw-bold mb-3">Disputes</h1>
@forelse ($disputes as $dispute)
    @php $submission = $dispute->submission; @endphp
    <div class="card rounded-4 mb-3"><div class="card-body">
        <h2 class="h5 fw-bold">{{ $submission->job->title }}</h2>
        <p class="text-secondary">{{ $submission->worker->name }} says: {{ $dispute->reason }}</p>
        @include('work.proof')
        @if ($dispute->status->value !== 'resolved')
            <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" data-confirm="Resolve this dispute?">
                @csrf
                <input class="form-control mb-2" name="note" placeholder="Your note" aria-label="Note" required>
                <button class="btn btn-success" name="decision" value="worker">Pay the worker</button>
                <button class="btn btn-outline-secondary" name="decision" value="client">Client is right</button>
            </form>
        @else
            <p class="mb-0">{{ str_replace('_', ' ', $dispute->resolution->value) }}: {{ $dispute->resolution_note }}</p>
        @endif
    </div></div>
@empty
    <div class="card rounded-4"><div class="card-body text-center text-secondary py-5">No disputes.</div></div>
@endforelse
{{ $disputes->links() }}
@endsection
