<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const PROTECTED = [User::SUPERADMIN_ROLE];

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('id')->get(),
            'permissions' => Permission::query()->where('name', '!=', 'tasks.view-all')->orderBy('name')->get(),
            'labels' => RolesAndPermissionsSeeder::PERMISSIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('roles', 'name')],
        ]);

        Role::create(['name' => strtolower($data['name']), 'guard_name' => 'web']);

        return back()->with('status', 'Peran dibuat.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if(in_array($role->name, self::PROTECTED), 403, 'Peran superadmin tidak dapat diubah.');

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => [Rule::exists('permissions', 'name')->whereNot('name', 'tasks.view-all')],
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('status', "Hak akses peran {$role->name} disimpan.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if(in_array($role->name, [...self::PROTECTED, 'admin', 'user']), 403, 'Peran bawaan tidak dapat dihapus.');
        abort_if($role->users()->exists(), 422, 'Peran masih dipakai pengguna.');

        $role->delete();

        return back()->with('status', 'Peran dihapus.');
    }
}
