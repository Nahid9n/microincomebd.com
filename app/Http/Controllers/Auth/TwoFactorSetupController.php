<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuditLogger;
use App\Services\Auth\Totp;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TwoFactorSetupController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor, private AuditLogger $audit) {}

    public function show(Request $request, Totp $totp): View
    {
        $user = $request->user();
        $secret = $user->hasTwoFactor() ? null : $this->twoFactor->prepare($user);

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'uri' => $secret ? $totp->uri($secret, $user->email, config('app.name')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_if($user->hasTwoFactor(), 403);

        $codes = $this->twoFactor->confirm($user, $data['code']);
        if (! $codes) {
            return back()->withErrors(['code' => 'That code is not valid.']);
        }

        // Sign out every other device.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())->delete();
        }
        $this->audit->log('auth.two_factor_enabled', $user);

        return redirect()->route('two-factor.setup')->with('recovery_codes', $codes);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        abort_if($request->user()->isStaff(), 403, 'Staff accounts must keep two-factor login on.');

        $this->twoFactor->disable($request->user());
        $this->audit->log('auth.two_factor_disabled', $request->user());

        return back()->with('status', 'Two-factor login is now off.');
    }
}
