@extends('layouts.app')
@section('title', 'Withdraw')

@section('content')
<h1 class="h3 fw-bold mb-3">Withdraw</h1>
<div class="d-flex flex-wrap gap-2 mb-3">
    @forelse ($wallets as $wallet)
        <span class="count-pill">Available <strong>{{ \App\Support\Money::format($wallet->available_minor, $wallet->currency_code) }}</strong></span>
    @empty
        <span class="text-secondary">You have no balance yet.</span>
    @endforelse
</div>
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <form class="card rounded-4 h-100" method="POST" action="{{ route('withdrawals.method') }}">
            @csrf
            <div class="card-body">
                <h2 class="h5 fw-bold">Add a payout account</h2>
                <select class="form-select mb-2" name="gateway_id" aria-label="Method">
                    @foreach ($gateways as $gateway)
                        <option value="{{ $gateway->id }}">{{ $gateway->name }}</option>
                    @endforeach
                </select>
                <input class="form-control mb-2" name="account" placeholder="bKash/Nagad number or bank details" aria-label="Account" required>
                <button class="btn btn-outline-secondary">Save account</button>
            </div>
        </form>
    </div>
    <div class="col-lg-7">
        <form class="card rounded-4 h-100" method="POST" action="{{ route('withdrawals.store') }}" data-confirm="Request this withdrawal?">
            @csrf
            <div class="card-body row g-2">
                <h2 class="h5 fw-bold">Request a withdrawal</h2>
                <div class="col-sm-6"><label class="form-label">To</label>
                    <select class="form-select" name="method_id" required>
                        @foreach ($methods as $method)
                            <option value="{{ $method->id }}">{{ $method->label }}</option>
                        @endforeach
                    </select></div>
                <div class="col-4 col-sm-2"><label class="form-label">Currency</label>
                    <select class="form-select" name="currency_code">
                        @foreach ($minimums as $code => $minimum)
                            <option>{{ $code }}</option>
                        @endforeach
                    </select></div>
                <div class="col-8 col-sm-4"><label class="form-label">Amount</label><input class="form-control" name="amount" inputmode="decimal" required></div>
                <div class="col-12 form-text">Minimum: @foreach ($minimums as $code => $minimum) {{ \App\Support\Money::format($minimum, $code) }} @endforeach</div>
                <div class="col-12"><button class="btn btn-primary">Request</button></div>
            </div>
        </form>
    </div>
</div>
<div class="card rounded-4"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Status</th><th>Payment ID</th></tr></thead>
    <tbody>
        @forelse ($withdrawals as $w)
            <tr><td>{{ $w->created_at->format('d M Y') }}</td><td>{{ $w->gateway->name }}</td><td>{{ \App\Support\Money::format($w->amount_minor, $w->currency_code) }}</td>
                <td>{{ $w->status->value }}</td><td>{{ $w->payout_reference }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No withdrawals yet.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $withdrawals->links() }}</div>
@endsection
