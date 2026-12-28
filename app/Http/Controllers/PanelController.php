<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\MicroJob;
use App\Models\User;
use App\Services\Auth\RegistrationService;
use App\Services\Dashboard\DashboardData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** One panel for everyone; each card and menu item depends on the user's permissions. */
class PanelController extends Controller
{
    public function index(Request $request, DashboardData $data): View
    {
        $user = $request->user();

        if ($user->isStaff()) {
            return $this->staff($user);
        }

        // Worker/client switch. Only a role the user really has can be shown.
        $mode = $request->query('as', $request->session()->get('mode'));
        if (! in_array($mode, User::MARKETPLACE_ROLES, true) || ! $user->hasRole($mode)) {
            $mode = $user->hasRole('worker') ? 'worker' : 'client';
        }
        $request->session()->put('mode', $mode);

        return view('panel.dashboard', ['user' => $user, 'mode' => $mode] + $data->$mode($user));
    }

    private function staff(User $user): View
    {
        $cards = [];

        if ($user->can('users.view')) {
            $cards += [
                'Total users' => User::count(),
                'Clients' => User::role('client')->count(),
                'Workers' => User::role('worker')->count(),
                'Suspended or banned' => User::where('status', '!=', UserStatus::Active)->count(),
            ];
        }
        if ($user->can('categories.manage')) {
            $cards['Active categories'] = Category::where('is_active', true)->count();
        }
        if ($user->hasRole('super-admin')) {
            $cards['All jobs'] = MicroJob::count();
        }

        return view('panel.staff', ['user' => $user, 'cards' => $cards]);
    }

    public function addRole(Request $request, RegistrationService $registration): RedirectResponse
    {
        abort_if($request->user()->isStaff(), 403);
        $data = $request->validate(['role' => ['required', Rule::in(User::MARKETPLACE_ROLES)]]);
        $registration->addMarketplaceRole($request->user(), $data['role']);

        return redirect()->route('home')->with('status', 'Your account now has the '.$data['role'].' role.');
    }
}
