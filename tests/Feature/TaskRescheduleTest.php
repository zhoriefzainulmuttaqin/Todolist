<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create()->assignRole('user');
        $this->actingAs($this->user);
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:05:00 UTC'));
    }

    public function test_task_lists_show_urgency_relative_to_the_jakarta_day(): void
    {
        $tasks = Task::factory()->for($this->user)->count(5)->sequence(
            ['title' => 'Konfirmasi', 'due_date' => '2026-12-30'],
            ['title' => 'Kirim berkas', 'due_date' => '2027-01-01'],
            ['title' => 'Cetak agenda', 'due_date' => '2027-01-02'],
            ['title' => 'Tinjau', 'due_date' => '2027-01-04'],
            ['title' => 'Sudah dikirim', 'due_date' => '2026-12-28', 'status' => 'done'],
        )->create();

        foreach (['list', 'board', 'table'] as $layout) {
            $this->get(route('tasks.index', ['layout' => $layout]))->assertOk()
                ->assertSeeText('Terlambat 2 hari')->assertSeeText('Besok')
                ->assertSee('>Hari ini</time>', false)->assertSeeText('4 Jan 2027')
                ->assertDontSeeText('Terlambat 4 hari')
                ->assertSee(route('tasks.reschedule', $tasks[0]))->assertDontSee(route('tasks.reschedule', $tasks[4]));
        }
        $this->get(route('tasks.show', $tasks[0]))->assertOk()->assertSeeText('30 Desember 2026');
    }

    public function test_rescheduling_changes_only_the_deadline_and_audits_the_change(): void
    {
        $task = Task::factory()->for($this->user)->create(['title' => 'Presentasi', 'due_date' => '2026-12-30', 'status' => 'waiting']);
        $today = route('tasks.index', ['view' => 'today']);

        $this->from($today)->patch(route('tasks.reschedule', $task), [
            'due_date' => '2027-01-01', 'status' => 'done',
        ])->assertRedirect($today)->assertSessionHasNoErrors();

        $this->assertSame('waiting', $task->fresh()->status);
        $this->assertSame('2027-01-01', $task->fresh()->due_date->toDateString());
        $this->patchJson(route('tasks.reschedule', $task), ['due_date' => '2027-01-01'])->assertNoContent();
        $this->assertSame(['due_date' => ['before' => '2026-12-30', 'after' => '2027-01-01']], $task->activities()->sole()->changes);
        $this->get($today)->assertOk()->assertViewHas('overdueCount', 0);
    }

    public function test_quick_rescheduling_rejects_invalid_or_past_dates_without_changing_the_task(): void
    {
        $task = Task::factory()->for($this->user)->create(['title' => 'Laporan', 'due_date' => '2026-12-30']);

        foreach (['2026-12-31', '2027-02-30', '', 'tomorrow'] as $date) {
            $this->patchJson(route('tasks.reschedule', $task), ['due_date' => $date])
                ->assertUnprocessable()->assertJsonValidationErrors('due_date');
        }

        $this->assertSame('2026-12-30', $task->fresh()->due_date->toDateString());
        $this->assertDatabaseCount('task_activities', 0);
    }

    public function test_cannot_reschedule_another_owners_task(): void
    {
        $task = Task::factory()->for(User::factory())->create(['title' => 'Pribadi', 'due_date' => '2026-12-30']);

        $this->patchJson(route('tasks.reschedule', $task), ['due_date' => '2027-01-02'])->assertForbidden();

        $this->assertSame('2026-12-30', $task->fresh()->due_date->toDateString());
    }
}
