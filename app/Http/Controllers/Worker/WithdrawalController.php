<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('money.withdrawals', [
            'wallets' => $user->wallets()->get(),
            'methods' => $user->paymentMethods()->with('gateway')->get(),
            'gateways' => PaymentGateway::where('is_active', true)->where('supports_payout', true)->where('driver', 'manual')->get(),
            'withdrawals' => $user->withdrawals()->with('gateway')->latest('id')->paginate(10),
            'minimums' => config('marketplace.min_withdrawal'),
        ]);
    }

    public function storeMethod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gateway_id' => ['required', Rule::exists('payment_gateways', 'id')->where('supports_payout', true)->where('is_active', true)],
            'account' => ['required', 'string', 'max:200'],
        ]);
        $gateway = PaymentGateway::findOrFail($data['gateway_id']);

        $request->user()->paymentMethods()->create([
            'gateway_id' => $gateway->id,
            'label' => $gateway->name.' •••'.mb_substr($data['account'], -4),
            'details' => ['account' => $data['account']],
        ]);

        return back()->with('status', 'Payout account saved.');
    }

    public function store(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'method_id' => ['required', 'integer'],
            'currency_code' => ['required', Rule::in(array_keys(config('marketplace.min_withdrawal')))],
            'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
        ]);
        $payments->requestWithdrawal($request->user()->id, (int) $data['method_id'], $data['currency_code'],
            Money::toMinor($data['amount']), config("marketplace.min_withdrawal.{$data['currency_code']}"));

        return back()->with('status', 'Withdrawal requested. The amount is locked until an admin pays it.');
    }
}
