<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentGateway;
use App\Models\Withdrawal;
use App\Services\Admin\AdminAudit;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private PaymentService $payments, private AdminAudit $audit) {}

    public function deposits(): View
    {
        return view('admin.deposits', ['deposits' => Deposit::with('user', 'gateway')
            ->orderByRaw("status <> 'pending'")->latest('id')->paginate(20)]);
    }

    public function reviewDeposit(Request $request, Deposit $deposit): RedirectResponse
    {
        $approve = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])]])['decision'] === 'approve';
        $this->payments->reviewDeposit($deposit->id, $request->user()->id, $approve);
        $this->audit->log($approve ? 'deposit.approved' : 'deposit.rejected', $deposit);

        return back()->with('status', 'Deposit updated.');
    }

    public function withdrawals(): View
    {
        return view('admin.withdrawals', ['withdrawals' => Withdrawal::with('user', 'gateway', 'method')
            ->orderByRaw("status <> 'requested'")->latest('id')->paginate(20)]);
    }

    public function reviewWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['paid', 'reject'])],
            'reference' => ['required_if:decision,paid', 'nullable', 'string', 'max:100'],
        ]);
        $data['decision'] === 'paid'
            ? $this->payments->markPaid($withdrawal->id, $request->user()->id, $data['reference'])
            : $this->payments->rejectWithdrawal($withdrawal->id, $request->user()->id);
        $this->audit->log("withdrawal.{$data['decision']}", $withdrawal, $data['reference'] ?? null);

        return back()->with('status', 'Withdrawal updated.');
    }

    public function gateways(): View
    {
        return view('admin.gateways', ['gateways' => PaymentGateway::where('driver', 'manual')->orderBy('id')->get()]);
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        abort_unless($gateway->driver === 'manual', 404);
        $gateway->update($request->validate([
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]));
        $this->audit->log('gateway.updated', $gateway);

        return back()->with('status', "{$gateway->name} saved.");
    }
}
