@extends('layouts.app')
@section('title', $job->title)

@section('content')
<a class="d-inline-block mb-3" href="{{ route('jobs.browse') }}">&larr; All jobs</a>
<div class="card rounded-4 mx-auto" style="max-width: 46rem">
    <div class="card-body p-4">
        @include('jobs.details')
    </div>
</div>
@endsection
