<?php

namespace App\Http\Controllers;

use App\Services\Auth\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route(match (true) {
            $user->isStaff() => 'admin.home',
            $user->hasRole('client') && ! $user->hasRole('worker') => 'client.home',
            default => 'worker.home',
        });
    }

    public function show(Request $request): View
    {
        return view('account.home', ['user' => $request->user(), 'area' => $request->route()->getName()]);
    }

    public function addRole(Request $request, RegistrationService $registration): RedirectResponse
    {
        abort_if($request->user()->isStaff(), 403);
        $data = $request->validate(['role' => ['required', Rule::in($request->user()::MARKETPLACE_ROLES)]]);
        $registration->addMarketplaceRole($request->user(), $data['role']);

        return redirect()->route($data['role'].'.home');
    }
}
