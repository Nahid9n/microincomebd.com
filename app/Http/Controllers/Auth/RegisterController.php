<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Country;
use App\Services\Auth\AuditLogger;
use App\Services\Auth\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', [
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'ref' => $request->query('ref'),
        ]);
    }

    public function store(RegisterRequest $request, RegistrationService $registration, AuditLogger $audit): RedirectResponse
    {
        $user = $registration->register($request->validated());
        event(new Registered($user)); // sends the verification email

        Auth::login($user);
        $request->session()->regenerate();
        $audit->log('auth.registered', $user);

        return redirect()->route('verification.notice');
    }
}
