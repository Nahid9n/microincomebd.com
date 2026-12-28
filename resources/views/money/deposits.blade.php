@extends('layouts.app')
@section('title', 'Deposit')

@section('content')
<h1 class="h3 fw-bold mb-3">Deposit money</h1>
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card rounded-4 h-100"><div class="card-body">
            <h2 class="h5 fw-bold">1. Send money</h2>
            @foreach ($gateways as $gateway)
                <div class="border-top py-2">
                    <div class="fw-semibold">{{ $gateway->name }}</div>
                    <div class="text-secondary" style="white-space: pre-line">{{ $gateway->instructions ?: 'Account number not added yet.' }}</div>
                </div>
            @endforeach
        </div></div>
    </div>
    <div class="col-lg-7">
        <form class="card rounded-4 h-100" method="POST" action="{{ route('client.deposits.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body row g-2">
                <h2 class="h5 fw-bold">2. Tell us about it</h2>
                <div class="col-sm-6"><label class="form-label">Method</label>
                    <select class="form-select" name="gateway_id" required>
                        @foreach ($gateways as $gateway)
                            <option value="{{ $gateway->id }}" @selected(old('gateway_id') == $gateway->id)>{{ $gateway->name }}</option>
                        @endforeach
                    </select></div>
                <div class="col-4 col-sm-2"><label class="form-label">Currency</label>
                    <select class="form-select" name="currency_code">
                        @foreach ($currencies as $code)
                            <option @selected(old('currency_code', 'BDT') === $code)>{{ $code }}</option>
                        @endforeach
                    </select></div>
                <div class="col-8 col-sm-4"><label class="form-label">Amount</label><input class="form-control" name="amount" inputmode="decimal" value="{{ old('amount') }}" required></div>
                <div class="col-sm-6"><label class="form-label">Transaction ID</label><input class="form-control" name="reference" value="{{ old('reference') }}" required></div>
                <div class="col-sm-6"><label class="form-label">Screenshot (optional)</label><input class="form-control" type="file" name="proof" accept="image/*"></div>
                <div class="col-12"><button class="btn btn-primary">Send for approval</button></div>
            </div>
        </form>
    </div>
</div>
<div class="card rounded-4"><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>Date</th><th>Method</th><th>Transaction ID</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
        @forelse ($deposits as $deposit)
            <tr><td>{{ $deposit->created_at->format('d M Y') }}</td><td>{{ $deposit->gateway->name }}</td><td>{{ $deposit->gateway_reference }}</td>
                <td>{{ \App\Support\Money::format($deposit->amount_minor, $deposit->currency_code) }}</td><td>{{ $deposit->status->value }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No deposits yet.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $deposits->links() }}</div>
@endsection
