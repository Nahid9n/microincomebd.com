@extends('layouts.app')
@section('title', 'Commission')

@section('content')
<h1 class="h3 fw-bold mb-3">Commission</h1>
<form class="card rounded-4" style="max-width: 32rem" method="POST" action="{{ route('admin.commission.update') }}">
    @csrf @method('PUT')
    <div class="card-body">
        <label class="form-label" for="percent">Platform share of the client's total (%)</label>
        <input class="form-control mb-2" id="percent" name="percent" inputmode="decimal" value="{{ old('percent', intdiv($bps, 100).'.'.str_pad($bps % 100, 2, '0', STR_PAD_LEFT)) }}" required>
        <p class="form-text">At 10%, a 90 reward costs the client 100.</p>
        <button class="btn btn-primary">Save</button>
    </div>
</form>
@endsection
