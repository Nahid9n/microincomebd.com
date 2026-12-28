<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function index(Request $request): View
    {
        return view('money.deposits', [
            'gateways' => PaymentGateway::where('is_active', true)->where('supports_deposit', true)->where('driver', 'manual')->get(),
            'currencies' => Currency::where('is_active', true)->pluck('code'),
            'deposits' => $request->user()->deposits()->with('gateway')->latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'gateway_id' => ['required', Rule::exists('payment_gateways', 'id')->where('driver', 'manual')],
            'currency_code' => ['required', Rule::exists('currencies', 'code')],
            'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'reference' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $path = $request->file('proof')?->store('deposit-slips', 'local');

        try {
            $payments->requestDeposit($request->user()->id, (int) $data['gateway_id'], $data['currency_code'],
                Money::toMinor($data['amount']), $data['reference'], $path);
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return back()->with('status', 'Deposit sent. It is added to your wallet after an admin checks the transaction.');
    }
}
