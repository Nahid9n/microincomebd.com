<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __invoke(Request $request): View
    {
        $userId = $request->user()->id;

        return view('money.wallet', [
            'wallets' => $request->user()->wallets()->get(),
            'entries' => LedgerEntry::with('transaction', 'account')
                ->whereHas('account.wallet', fn ($q) => $q->where('user_id', $userId))
                ->latest('id')->paginate(20),
        ]);
    }
}
