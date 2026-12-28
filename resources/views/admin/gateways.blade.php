@extends('layouts.app')
@section('title', 'Payment accounts')

@section('content')
<h1 class="h3 fw-bold mb-1">Payment accounts</h1>
<p class="text-secondary">Write the number or bank account clients should send money to.</p>
@foreach ($gateways as $gateway)
    <form class="card rounded-4 mb-2" method="POST" action="{{ route('admin.gateways.update', $gateway) }}">
        @csrf @method('PUT')
        <div class="card-body row g-2">
            <div class="col-md-2 fw-bold">{{ $gateway->name }}</div>
            <div class="col-md-6"><textarea class="form-control" name="instructions" rows="2" aria-label="Instructions" placeholder="Send Money to 01XXXXXXXXX (Personal)">{{ $gateway->instructions }}</textarea></div>
            <div class="col-md-2"><select class="form-select" name="is_active" aria-label="State">
                <option value="1" @selected($gateway->is_active)>Active</option>
                <option value="0" @selected(! $gateway->is_active)>Off</option>
            </select></div>
            <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Save</button></div>
        </div>
    </form>
@endforeach
@endsection
