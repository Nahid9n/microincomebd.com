<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles', [
            'roles' => Role::with('permissions')->where('name', '!=', 'super-admin')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Role $role, AdminAudit $audit): RedirectResponse
    {
        abort_if($role->name === 'super-admin', 403);
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(self::allowedFor($role->name))],
        ]);

        $role->syncPermissions($data['permissions'] ?? []);
        $audit->log('role.permissions_updated', $role, implode(', ', $data['permissions'] ?? []));

        return back()->with('status', "Permissions saved for {$role->name}.");
    }

    public static function allowedFor(string $role): array
    {
        $group = in_array($role, User::MARKETPLACE_ROLES, true) ? 'marketplace' : 'admin';

        return config("marketplace.permissions.$group");
    }
}
