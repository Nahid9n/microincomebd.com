<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\UserModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::exists('roles', 'name')],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        $users = User::with('roles')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(
                fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->role($r))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.users', ['users' => $users, 'roles' => Role::orderBy('name')->pluck('name'), 'filters' => $filters]);
    }

    public function status(Request $request, User $user, UserModerationService $moderation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $moderation->setStatus($request->user(), $user, UserStatus::from($data['status']), $data['reason']);

        return back()->with('status', "{$user->name} is now {$data['status']}.");
    }
}
