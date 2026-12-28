<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = ['email' => strtolower($request->string('email')), 'password' => (string) $request->string('password')];

        if (! Auth::validate($credentials)) {
            $this->audit->log('auth.failed', null, ['email' => $credentials['email']]);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = User::where('email', $credentials['email'])->firstOrFail();
        if ($user->status === UserStatus::Banned) {
            throw ValidationException::withMessages(['email' => 'This account has been banned.']);
        }

        // "Remember me" is never offered to staff.
        Auth::login($user, $request->boolean('remember') && ! $user->isStaff());

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit->log('auth.login', $user);

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->audit->log('auth.logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
