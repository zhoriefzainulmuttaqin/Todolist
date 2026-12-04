<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->seedDevelopmentAdmin();

            return;
        }

        DB::transaction(function (): void {
            $role = Role::query()
                ->where('name', User::SUPERADMIN_ROLE)
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->first();

            if ($role && User::role($role)->exists()) {
                $this->command?->info('Superadmin already exists. Bootstrap skipped.');

                return;
            }

            $email = trim((string) config('superadmin.email'));
            $password = config('superadmin.password');

            if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Set SUPERADMIN_EMAIL to a valid email address.');
            }

            if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72 || trim($password) === '') {
                throw new RuntimeException('Set SUPERADMIN_PASSWORD to a strong password of 16 to 72 bytes.');
            }

            if (User::query()->where('email', $email)->exists()) {
                throw new RuntimeException('SUPERADMIN_EMAIL belongs to an existing account.');
            }

            $this->call(RolesAndPermissionsSeeder::class);

            $admin = User::query()->forceCreate([
                'name' => config('superadmin.name') ?: 'Super Admin',
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $admin->assignRole(User::SUPERADMIN_ROLE);
        }, 3);
    }

    private function seedDevelopmentAdmin(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $email = config('superadmin.email') ?? 'superadmin@todo.test';
        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?: config('superadmin.name');
        $admin->is_active = true;

        if (! $admin->exists) {
            $admin->password = config('superadmin.password') ?? 'password';
        }

        $admin->email_verified_at ??= now();
        $admin->save();
        $admin->syncRoles(User::SUPERADMIN_ROLE);

        Task::whereNull('user_id')->update(['user_id' => $admin->id]);
    }
}
