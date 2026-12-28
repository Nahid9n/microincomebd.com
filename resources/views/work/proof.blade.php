@foreach ($submission->revisions->sortBy('number') as $revision)
    <div class="border rounded-3 p-3 mb-2">
        <div class="small text-secondary mb-1">Sent {{ $revision->created_at->diffForHumans() }} (try {{ $revision->number }})</div>
        <div style="white-space: pre-line; overflow-wrap: anywhere">{{ $revision->text_proof }}</div>
        @foreach ($revision->files as $file)
            <a class="btn btn-sm btn-outline-secondary mt-2" href="{{ route('files.proof', $file) }}">Download file {{ $loop->iteration }}</a>
        @endforeach
        @foreach ($revision->reviews as $review)
            <div class="small mt-2"><strong>{{ str_replace('_', ' ', $review->decision->value) }}</strong> {{ $review->reason }}</div>
        @endforeach
    </div>
@endforeach
