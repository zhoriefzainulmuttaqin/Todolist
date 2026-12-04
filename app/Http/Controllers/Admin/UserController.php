<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::with('roles')->withCount('tasks')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($this->assignableRoles()->pluck('name'))],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);
        $user->syncRoles($data['role']);

        return redirect()->route('admin.users.index')->with('status', 'Pengguna dibuat.');
    }

    public function edit(User $user): View
    {
        $this->guardSuperadmin($user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperadmin($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($this->assignableRoles()->pluck('name'))],
        ]);

        $isSelf = $user->is($request->user());

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $isSelf ? true : $request->boolean('is_active'),
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        if (! $isSelf) {
            $user->syncRoles($data['role']);
        }

        return redirect()->route('admin.users.index')->with('status', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperadmin($user);
        abort_if($user->is($request->user()), 403, 'Tidak dapat menghapus akun sendiri.');

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Pengguna dihapus.');
    }

    /** Only a superadmin may touch superadmin accounts or hand out the superadmin role. */
    private function guardSuperadmin(User $target): void
    {
        abort_if(
            $target->isSuperadmin() && ! request()->user()->isSuperadmin(),
            403,
            'Hanya superadmin yang dapat mengubah superadmin.',
        );
    }

    private function assignableRoles()
    {
        return Role::orderBy('name')->get()->reject(
            fn (Role $r) => $r->name === User::SUPERADMIN_ROLE && ! request()->user()->isSuperadmin()
        )->values();
    }
}
