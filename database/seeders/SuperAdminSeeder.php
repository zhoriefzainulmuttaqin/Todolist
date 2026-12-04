<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $email = env('SUPERADMIN_EMAIL', 'superadmin@todo.test');

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?: env('SUPERADMIN_NAME', 'Super Admin');
        $admin->is_active = true;

        // Password is only set on first creation, so re-seeding never resets it.
        if (! $admin->exists) {
            $admin->password = env('SUPERADMIN_PASSWORD', 'password');
        }

        $admin->email_verified_at ??= now();
        $admin->save();
        $admin->syncRoles(User::SUPERADMIN_ROLE);

        // Adopt tasks created before accounts existed.
        Task::whereNull('user_id')->update(['user_id' => $admin->id]);
    }
}
