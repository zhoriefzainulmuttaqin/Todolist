<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_superadmin_with_all_permissions(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $admin = User::where('email', 'superadmin@todo.test')->firstOrFail();

        $this->assertTrue($admin->isSuperadmin());
        $this->assertTrue($admin->can('roles.manage'));
        $this->assertTrue($admin->can('anything.at.all')); // Gate::before bypass
    }

    public function test_seeding_twice_does_not_reset_password_or_duplicate(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $admin = User::where('email', 'superadmin@todo.test')->first();
        $admin->update(['password' => 'changed-pass-123']);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(\Hash::check('changed-pass-123', $admin->fresh()->password));
    }

    public function test_login_logout_and_inactive_block(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $this->post('/login', ['email' => 'superadmin@todo.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'superadmin@todo.test', 'password' => 'password'])->assertRedirect('/tasks?view=today');
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        User::query()->update(['is_active' => false]);
        $this->post('/login', ['email' => 'superadmin@todo.test', 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_regular_user_cannot_access_admin_areas(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create()->assignRole('user');

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/roles')->assertForbidden();
    }

    public function test_admin_manages_users_but_not_roles_or_superadmins(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $super = User::where('email', 'superadmin@todo.test')->first();
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/roles')->assertForbidden();
        $this->actingAs($admin)->get("/admin/users/{$super->id}/edit")->assertForbidden();

        // cannot hand out the superadmin role
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'X', 'email' => 'x@x.test', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'superadmin',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'X', 'email' => 'x@x.test', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'user',
        ])->assertRedirect('/admin/users');
        $this->assertTrue(User::where('email', 'x@x.test')->first()->hasRole('user'));
    }

    public function test_superadmin_edits_role_permissions_and_cannot_delete_self(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $super = User::where('email', 'superadmin@todo.test')->first();
        $role = Role::findByName('user');

        $this->actingAs($super)->put("/admin/roles/{$role->id}", ['permissions' => ['tasks.view']])->assertRedirect();
        $this->assertSame(['tasks.view'], $role->fresh()->permissions->pluck('name')->all());

        $this->actingAs($super)->put('/admin/roles/'.Role::findByName('superadmin')->id, ['permissions' => []])->assertForbidden();
        $this->actingAs($super)->delete("/admin/users/{$super->id}")->assertForbidden();
    }

    public function test_superadmin_task_list_respects_personal_ownership(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $super = User::where('email', 'superadmin@todo.test')->first();
        $other = User::factory()->create()->assignRole('user');
        Task::create(['title' => 'Punya orang lain', 'user_id' => $other->id]);

        $this->actingAs($super)->get('/tasks')->assertOk()->assertDontSeeText('Punya orang lain');
    }

    public function test_connect_token_flow(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create()->assignRole('user');

        $this->actingAs($user)->post('/connect/token')->assertRedirect('/connect');
        $plain = session('plain_token');

        $this->assertStringStartsWith('todo_', $plain);
        $this->assertNull(User::find($user->id)->getAttributes()['api_token'] === $plain ? 'plain' : null);
        $this->assertSame($user->id, User::findByApiToken($plain)->id);

        $this->actingAs($user)->delete('/connect/token');
        $this->assertNull(User::findByApiToken($plain));
    }
}
