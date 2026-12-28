@extends('layouts.app')
@section('title', 'Wallet history')

@section('content')
<h1 class="h3 fw-bold mb-3">Wallet history</h1>
<div class="row g-3 mb-3">
    @foreach ($wallets as $wallet)
        @foreach (['Available' => $wallet->available_minor, 'Pending' => $wallet->pending_minor, 'Locked' => $wallet->locked_minor] as $label => $amount)
            <div class="col-md-4"><div class="card rounded-4"><div class="card-body">
                <div class="small text-secondary">{{ $label }}</div><div class="fs-4 fw-bold">{{ \App\Support\Money::format($amount, $wallet->currency_code) }}</div>
            </div></div></div>
        @endforeach
    @endforeach
</div>
<div class="card rounded-4"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Date</th><th>What</th><th>Balance</th><th class="text-end">Change</th><th class="text-end">After</th></tr></thead>
    <tbody>
        @forelse ($entries as $entry)
            <tr><td>{{ $entry->created_at->format('d M Y H:i') }}</td><td>{{ str_replace('_', ' ', $entry->transaction->type->value) }}</td>
                <td>{{ str_replace('user_', '', $entry->account->type->value) }}</td>
                <td class="text-end {{ $entry->direction->value === 'credit' ? 'text-success' : 'text-danger' }}">{{ $entry->direction->value === 'credit' ? '+' : '−' }} {{ \App\Support\Money::format($entry->amount_minor, $entry->currency_code) }}</td>
                <td class="text-end">{{ \App\Support\Money::format($entry->balance_after_minor, $entry->currency_code) }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No transactions yet.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $entries->links() }}</div>
@endsection
