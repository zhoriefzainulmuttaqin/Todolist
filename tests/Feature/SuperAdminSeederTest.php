<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'release-admin@example.test';

    private const PASSWORD = 'test-only-bootstrap-secret';

    public function test_production_creates_the_configured_admin_and_keeps_task_owners(): void
    {
        $this->configureProductionBootstrap(self::EMAIL, self::PASSWORD);
        $orphan = Task::factory()->create(['title' => 'Imported task', 'user_id' => null]);
        $owned = Task::factory()->for(User::factory())->create(['title' => 'Existing task']);

        $this->runProductionSeeder();

        $admin = User::query()->where('email', self::EMAIL)->firstOrFail();
        $this->assertSame('Release Admin', $admin->name);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->isSuperadmin());
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
        $this->assertDatabaseHas('tasks', ['id' => $orphan->id, 'user_id' => null]);
        $this->assertDatabaseHas('tasks', ['id' => $owned->id, 'user_id' => $owned->user_id]);
    }

    #[TestWith([null, null, 'SUPERADMIN_EMAIL'], 'missing credentials')]
    #[TestWith(['invalid-email', self::PASSWORD, 'SUPERADMIN_EMAIL'], 'invalid email')]
    #[TestWith([self::EMAIL, null, 'SUPERADMIN_PASSWORD'], 'missing password')]
    #[TestWith([self::EMAIL, 'password', 'SUPERADMIN_PASSWORD'], 'development default')]
    #[TestWith([self::EMAIL, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789abcdefghijk', 'SUPERADMIN_PASSWORD'], 'password over bcrypt limit')]
    public function test_production_rejects_missing_or_invalid_bootstrap_credentials(?string $email, ?string $password, string $setting): void
    {
        $this->configureProductionBootstrap($email, $password);

        $this->assertThrows(fn () => $this->runProductionSeeder(), RuntimeException::class, $setting);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('roles', 0);
    }

    public function test_production_does_not_promote_or_reactivate_an_existing_user_with_the_configured_email(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->unverified()->create(['email' => self::EMAIL, 'is_active' => false])->assignRole('user');
        $this->configureProductionBootstrap(self::EMAIL, self::PASSWORD);

        $this->assertThrows(fn () => $this->runProductionSeeder(), RuntimeException::class, 'belongs to an existing account');

        $this->assertDatabaseCount('users', 1);
        $existing = $user->fresh();
        $this->assertSame(['user'], $existing->getRoleNames()->all());
        $this->assertFalse($existing->is_active);
        $this->assertNull($existing->email_verified_at);
        $this->assertSame($user->password, $existing->password);
    }

    #[TestWith([null])]
    #[TestWith([self::EMAIL])]
    #[TestWith(['other-admin@example.test'])]
    public function test_reseeding_production_preserves_an_existing_admin_and_never_creates_another(?string $email): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->unverified()->create(['email' => self::EMAIL, 'is_active' => false])
            ->assignRole(User::SUPERADMIN_ROLE, 'user');
        $orphan = Task::factory()->create(['title' => 'Later unowned task', 'user_id' => null]);
        $this->configureProductionBootstrap($email, $email === null ? null : self::PASSWORD);

        $this->runProductionSeeder();

        $this->assertDatabaseCount('users', 1);
        $existing = $admin->fresh();
        $this->assertSame($admin->name, $existing->name);
        $this->assertSame($admin->password, $existing->password);
        $this->assertFalse($existing->is_active);
        $this->assertNull($existing->email_verified_at);
        $this->assertSame([User::SUPERADMIN_ROLE, 'user'], $existing->getRoleNames()->sort()->values()->all());
        $this->assertDatabaseHas('tasks', ['id' => $orphan->id, 'user_id' => null]);
    }

    public function test_development_seeding_still_assigns_legacy_unowned_tasks(): void
    {
        $task = Task::factory()->create(['title' => 'Existing local task', 'user_id' => null]);

        $this->seed(SuperAdminSeeder::class);

        $admin = User::query()->where('email', 'superadmin@todo.test')->firstOrFail();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'user_id' => $admin->id]);
    }

    private function configureProductionBootstrap(?string $email, ?string $password): void
    {
        $this->app->instance('env', 'production');
        config([
            'superadmin.email' => $email,
            'superadmin.name' => 'Release Admin',
            'superadmin.password' => $password,
        ]);
    }

    private function runProductionSeeder(): void
    {
        $this->artisan('db:seed', [
            '--class' => SuperAdminSeeder::class,
            '--force' => true,
            '--no-interaction' => true,
        ])->assertSuccessful()->run();
    }
}
