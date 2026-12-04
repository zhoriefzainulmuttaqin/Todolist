<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Support\TaskLifecycle;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TaskLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_task_writes_record_actor_channel_and_meaningful_changes(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create(['name' => 'Rani'])->assignRole('user');
        $lifecycle = app(TaskLifecycle::class);

        $task = $lifecycle->create($owner, ['title' => 'Siapkan laporan', 'due_date' => '2026-12-05']);
        $created = $task->activities()->sole();

        $this->assertSame($owner->id, $task->user_id);
        $this->assertSame('todo', $task->status);
        $this->assertFalse($task->is_completed);
        $this->assertSame([$owner->id, $owner->name, 'web', 'created'], [$created->actor_id, $created->actor_name, $created->channel, $created->action]);
        $this->assertEquals(['before' => null, 'after' => 'Siapkan laporan'], $created->changes['title']);

        $lifecycle->update($owner, $task, ['due_date' => '2026-12-05']);

        $this->assertDatabaseCount('task_activities', 1);

        $updated = $lifecycle->update($owner, $task, [
            'title' => 'Kirim laporan',
            'status' => 'in_progress',
            'assigned_user_id' => (string) $pic->id,
        ]);
        $activity = $task->activities()->where('action', 'updated')->sole();

        $this->assertTrue($updated->assignedUser->is($pic));
        $this->assertEquals([
            'title' => ['before' => 'Siapkan laporan', 'after' => 'Kirim laporan'],
            'status' => ['before' => 'todo', 'after' => 'in_progress'],
            'assigned_user_id' => ['before' => null, 'after' => $pic->id, 'before_label' => null, 'after_label' => 'Rani'],
        ], $activity->changes);

        $done = $lifecycle->changeStatus($pic, $updated, 'done', 'mcp');
        $lifecycle->changeStatus($pic, $updated, 'done', 'mcp');
        $statusChange = $task->activities()->where('action', 'status_changed')->sole();

        $this->assertTrue($done->is_completed);
        $this->assertSame([$pic->id, 'mcp'], [$statusChange->actor_id, $statusChange->channel]);
        $this->assertEquals(['status' => ['before' => 'in_progress', 'after' => 'done']], $statusChange->changes);
        $this->assertDatabaseCount('task_activities', 3);
    }

    public function test_archiving_and_restoring_preserve_status_and_log_once_per_change(): void
    {
        $this->freezeTime();

        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Selesai', 'is_completed' => true]);
        $lifecycle = app(TaskLifecycle::class);

        $archived = $lifecycle->archive($owner, $task);
        $lifecycle->archive($owner, $task);
        $archiveActivity = $task->activities()->where('action', 'archived')->sole();

        $this->assertSame('done', $archived->status);
        $this->assertTrue($archived->is_completed);
        $this->assertNotNull($archived->archived_at);
        $this->assertNull(Task::active()->find($task->id));
        $this->assertNull($archiveActivity->changes['archived_at']['before']);
        $this->assertNotNull($archiveActivity->changes['archived_at']['after']);

        $restored = $lifecycle->restore($owner, $archived);
        $lifecycle->restore($owner, $archived);
        $restoreActivity = $task->activities()->where('action', 'restored')->sole();

        $this->assertSame('done', $restored->status);
        $this->assertTrue($restored->is_completed);
        $this->assertNull($restored->archived_at);
        $this->assertNotNull(Task::active()->find($task->id));
        $this->assertEquals([
            'before' => $archiveActivity->changes['archived_at']['after'],
            'after' => null,
        ], $restoreActivity->changes['archived_at']);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseCount('task_activities', 2);
    }

    public function test_legacy_toggle_reads_current_status_for_a_stale_task_model(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Pembayaran', 'status' => 'waiting']);
        $lifecycle = app(TaskLifecycle::class);

        $first = $lifecycle->toggle($owner, $task);
        $second = $lifecycle->toggle($owner, $task);

        $this->assertTrue($first->is_completed);
        $this->assertSame('todo', $second->status);
        $this->assertFalse($second->is_completed);
        $this->assertDatabaseCount('task_activities', 2);
    }

    public function test_assignment_visibility_and_access_follow_task_permissions(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create()->assignRole('user');
        $admin = User::factory()->create()->assignRole('admin');
        $unrelated = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->for($pic, 'assignedUser')->create(['title' => 'Tugas PIC']);
        Task::factory()->for($owner)->create(['title' => 'Tugas pribadi']);

        $this->assertSame([$task->id], Task::active()->visibleTo($pic)->pluck('id')->all());
        $this->assertTrue($pic->can('view', $task));
        $this->assertTrue($pic->can('updateStatus', $task));
        $this->assertFalse($pic->can('update', $task));
        $this->assertFalse($pic->can('delete', $task));
        $this->assertFalse($pic->can('restore', $task));
        $this->assertFalse($unrelated->can('view', $task));
        $this->assertTrue($admin->can('update', $task));
        $this->assertTrue($admin->can('delete', $task));

        $pic->syncRoles([]);
        $pic->givePermissionTo('tasks.view');
        $this->assertTrue($pic->can('view', $task));
        $this->assertFalse($pic->can('updateStatus', $task));

        $archived = app(TaskLifecycle::class)->archive($owner, $task);
        $this->assertFalse($pic->can('view', $archived));
        $this->assertFalse($owner->can('update', $archived));
        $this->assertFalse($admin->can('updateStatus', $archived));
        $this->assertTrue($owner->can('restore', $archived));
        $this->assertTrue($admin->can('restore', $archived));
    }

    public function test_an_old_assignment_cannot_authorize_a_status_change(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->for($pic, 'assignedUser')->create(['title' => 'Tugas PIC']);
        $lifecycle = app(TaskLifecycle::class);

        $lifecycle->update($owner, $task, ['assigned_user_id' => null]);

        $this->expectException(AuthorizationException::class);

        $lifecycle->changeStatus($pic, $task, 'done');
    }

    public function test_a_stale_task_model_cannot_update_an_archived_row(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->for($pic, 'assignedUser')->create(['title' => 'Tugas arsip']);
        $lifecycle = app(TaskLifecycle::class);

        $lifecycle->archive($owner, $task);

        $this->expectException(ModelNotFoundException::class);

        $lifecycle->changeStatus($pic, $task, 'done');
    }

    public function test_activity_write_failure_rolls_back_the_task_change(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Judul awal']);
        TaskActivity::creating(function (): never {
            throw new RuntimeException('Audit write failed.');
        });

        try {
            app(TaskLifecycle::class)->update($owner, $task, ['title' => 'Judul baru']);
            $this->fail('The audit failure was ignored.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit write failed.', $exception->getMessage());
        }

        $this->assertSame('Judul awal', $task->fresh()->title);
        $this->assertDatabaseCount('task_activities', 0);
    }
}
