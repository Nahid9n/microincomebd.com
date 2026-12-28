@extends('layouts.app')
@section('title', 'Deposits')

@section('content')
<h1 class="h3 fw-bold mb-1">Deposits</h1>
<p class="text-secondary">Check the transaction ID and amount in your real bKash, Nagad or bank statement before approving.</p>
<div class="card rounded-4"><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>User</th><th>Method</th><th>Transaction ID</th><th>Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
        @forelse ($deposits as $deposit)
            <tr><td>{{ $deposit->user->name }}<br><small>{{ $deposit->user->email }}</small></td><td>{{ $deposit->gateway->name }}</td>
                <td>{{ $deposit->gateway_reference }} @if ($deposit->proof_path)<br><a href="{{ route('files.slip', $deposit) }}">Screenshot</a>@endif</td>
                <td>{{ \App\Support\Money::format($deposit->amount_minor, $deposit->currency_code) }}</td><td>{{ $deposit->status->value }}</td>
                <td class="text-nowrap">
                    @if ($deposit->status->value === 'pending')
                        <form method="POST" action="{{ route('admin.deposits.review', $deposit) }}" data-confirm="Are you sure?">
                            @csrf
                            <button class="btn btn-sm btn-success" name="decision" value="approve">Approve</button>
                            <button class="btn btn-sm btn-outline-danger" name="decision" value="reject">Reject</button>
                        </form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">No deposits.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $deposits->links() }}</div>
@endsection
