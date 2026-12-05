<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->owner = User::factory()->create()->assignRole('user');
    }

    public function test_archive_and_restore_preserve_the_task_and_record_the_actor(): void
    {
        $task = Task::factory()->for($this->owner)->create(['title' => 'Tugas rilis', 'is_completed' => true]);

        $this->actingAs($this->owner)->delete(route('tasks.destroy', $task))->assertRedirect();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Tugas rilis']);
        $this->assertNotNull($task->fresh()->archived_at);
        $this->get(route('tasks.index'))->assertDontSeeText('Tugas rilis');
        $this->get('/tasks/archive')->assertOk()->assertSeeText('Tugas rilis');
        $this->get("/tasks/{$task->id}/history")->assertOk()->assertSeeText('Diarsipkan');
        $this->patch("/tasks/{$task->id}/restore")->assertRedirect();
        $this->assertNull($task->fresh()->archived_at);
        $this->assertTrue($task->fresh()->is_completed);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'actor_id' => $this->owner->id,
            'action' => 'restored',
            'channel' => 'web',
        ]);
    }

    public function test_bulk_archive_uses_the_visible_query_and_reports_the_affected_count(): void
    {
        $filter = ['view' => 'date', 'date' => '2026-12-04', 'layout' => 'board', 'filter' => 'completed', 'q' => 'Rilis'];
        $selected = Task::factory()->for($this->owner)->create(['title' => 'Rilis dipilih', 'due_date' => '2026-12-04', 'is_completed' => true]);
        $otherDay = Task::factory()->for($this->owner)->create(['title' => 'Rilis besok', 'due_date' => '2026-12-05', 'is_completed' => true]);
        $otherTitle = Task::factory()->for($this->owner)->create(['title' => 'Tiket', 'due_date' => '2026-12-04', 'is_completed' => true]);
        $active = Task::factory()->for($this->owner)->create(['title' => 'Rilis aktif', 'due_date' => '2026-12-04']);
        $other = Task::factory()->create(['title' => 'Rilis orang lain', 'due_date' => '2026-12-04', 'is_completed' => true]);

        $this->actingAs($this->owner)->get(route('tasks.index', $filter))
            ->assertOk()->assertSeeText('Arsipkan 1 tugas selesai');
        $this->delete(route('tasks.clear', $filter))
            ->assertRedirect(route('tasks.index', $filter))
            ->assertSessionHas('status', '1 tugas selesai diarsipkan.');

        $this->assertNotNull($selected->fresh()->archived_at);
        foreach ([$otherDay, $otherTitle, $active, $other] as $task) {
            $this->assertNull($task->fresh()->archived_at);
        }
    }

    public function test_filters_are_preserved_after_edit_and_status_change(): void
    {
        $filter = ['view' => 'date', 'date' => '2026-12-04', 'layout' => 'board', 'filter' => 'active', 'q' => 'Rilis'];
        $task = Task::factory()->for($this->owner)->create(['title' => 'Rilis lokal', 'due_date' => '2026-12-04']);
        $returnTo = route('tasks.index', $filter);

        $this->actingAs($this->owner)->get($returnTo)->assertOk()->assertSeeText('Belum dikerjakan');
        $this->put(route('tasks.update', ['task' => $task, ...$filter]), ['title' => 'Rilis web', 'due_date' => '2026-12-04'])
            ->assertRedirect($returnTo);
        $this->patch('/tasks/'.$task->id.'/status?'.http_build_query($filter), ['status' => 'waiting'])
            ->assertRedirect($returnTo);
        $this->assertSame('waiting', $task->fresh()->status);
        $this->assertFalse($task->fresh()->is_completed);
        $this->get($returnTo)->assertSeeInOrder(['Menunggu', 'Rilis web']);
    }

    public function test_pic_is_filterable_by_label_and_only_the_owner_can_advance_status(): void
    {
        $pic = User::factory()->create(['name' => 'PIC QA'])->assignRole('user');
        $outsider = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($this->owner)->create(['title' => 'Pemeriksaan rilis']);
        Task::factory()->for($this->owner)->create(['title' => 'Tugas pemilik lain']);

        $this->actingAs($this->owner)->put(route('tasks.update', $task), [
            'title' => $task->title,
            'assignee' => $pic->name,
        ])->assertRedirect();
        $this->assertSame($pic->name, $task->fresh()->assignee);
        $this->assertNull($task->fresh()->assigned_user_id);
        $this->get(route('tasks.index', ['layout' => 'board', 'pic_name' => $pic->name]))
            ->assertOk()->assertSeeText('Pemeriksaan rilis')->assertDontSeeText('Tugas pemilik lain');

        $this->actingAs($pic)->get(route('tasks.index', ['layout' => 'board']))
            ->assertOk()->assertDontSeeText('Pemeriksaan rilis');
        $this->patch(route('tasks.status', $task), ['status' => 'in_progress'])->assertForbidden();
        $this->get(route('tasks.edit', $task))->assertForbidden();
        $this->delete(route('tasks.destroy', $task))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('tasks.status', $task), ['status' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $task->fresh()->status);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id, 'actor_id' => $this->owner->id, 'action' => 'status_changed', 'channel' => 'web',
        ]);
        $this->actingAs($outsider)->get(route('tasks.history', $task))->assertForbidden();
    }

    public function test_saving_task_details_cannot_revert_a_recent_status_change(): void
    {
        $task = Task::factory()->for($this->owner)->create(['title' => 'Tugas QA']);

        $this->actingAs($this->owner)->get(route('tasks.edit', $task))->assertOk();

        $this->patch(route('tasks.status', $task), ['status' => 'done'])->assertRedirect();
        $this->actingAs($this->owner)->put(route('tasks.update', $task), ['title' => 'Nama QA baru', 'status' => 'todo'])
            ->assertRedirect();

        $this->assertSame('Nama QA baru', $task->fresh()->title);
        $this->assertSame('done', $task->fresh()->status);
        $this->assertTrue($task->fresh()->is_completed);
    }
}
