@extends('layouts.app')
@section('title', 'Withdrawals')

@section('content')
<h1 class="h3 fw-bold mb-1">Withdrawals</h1>
<p class="text-secondary">Send the money first, then enter its transaction ID and press Paid.</p>
<div class="card rounded-4"><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>User</th><th>Send to</th><th>Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
        @forelse ($withdrawals as $w)
            <tr><td>{{ $w->user->name }}<br><small>{{ $w->user->email }}</small></td>
                <td>{{ $w->gateway->name }}<br><span class="font-monospace">{{ $w->method->details['account'] ?? '' }}</span></td>
                <td>{{ \App\Support\Money::format($w->amount_minor, $w->currency_code) }}</td><td>{{ $w->status->value }}</td>
                <td>
                    @if ($w->status->value === 'requested')
                        <form class="d-flex gap-2" method="POST" action="{{ route('admin.withdrawals.review', $w) }}" data-confirm="Are you sure?">
                            @csrf
                            <input class="form-control form-control-sm" name="reference" placeholder="Transaction ID" aria-label="Transaction ID">
                            <button class="btn btn-sm btn-success" name="decision" value="paid">Paid</button>
                            <button class="btn btn-sm btn-outline-danger" name="decision" value="reject">Reject</button>
                        </form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No withdrawals.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $withdrawals->links() }}</div>
@endsection
