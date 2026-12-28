<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AuditLogger;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request) ? view('auth.two-factor-challenge') : redirect()->route('login');
    }

    public function store(Request $request, TwoFactorService $twoFactor, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $code = strtolower(str_replace(' ', '', $data['code']));
        $passed = preg_match('/^\d{6}$/', $code)
            ? $twoFactor->verifyCode($user, $code)
            : $twoFactor->useRecoveryCode($user, $code);

        if (! $passed) {
            $audit->log('auth.two_factor_failed', $user);

            return back()->withErrors(['code' => 'That code is not valid.']);
        }

        $request->session()->forget('2fa');
        Auth::login($user);

        return LoginController::finish($request, $user, $audit);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('2fa');
        if (! $pending || $pending['expires'] < now()->timestamp) {
            return null;
        }

        $user = User::find($pending['user']);

        return $user?->status === UserStatus::Banned ? null : $user;
    }
}
