@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<h1 class="h3 fw-bold mb-3">Hello, {{ $user->name }}</h1>
<div class="row g-3">
    @foreach ($cards as $label => $value)
        <div class="col-6 col-xl-3">
            <div class="card rounded-4 h-100"><div class="card-body">
                <div class="text-secondary small">{{ $label }}</div>
                <div class="fs-3 fw-bold">{{ number_format($value) }}</div>
            </div></div>
        </div>
    @endforeach
</div>
@endsection
