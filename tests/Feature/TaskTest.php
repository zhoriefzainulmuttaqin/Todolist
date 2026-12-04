<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create()->assignRole('user');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_tasks_page_loads(): void
    {
        $this->actingAs($this->user)->get('/tasks')->assertOk();
    }

    public function test_task_can_be_created_for_current_user(): void
    {
        $this->actingAs($this->user)->post('/tasks', ['title' => 'Belajar Laravel'])->assertRedirect();

        $this->assertDatabaseHas('tasks', ['title' => 'Belajar Laravel', 'user_id' => $this->user->id]);
    }

    public function test_title_is_required(): void
    {
        $this->actingAs($this->user)->post('/tasks', ['title' => ''])->assertSessionHasErrors('title');
    }

    public function test_task_can_be_toggled_updated_and_archived(): void
    {
        $task = Task::create(['title' => 'A', 'user_id' => $this->user->id]);
        $this->actingAs($this->user);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertTrue($task->fresh()->is_completed);

        $this->put("/tasks/{$task->id}", ['title' => 'B']);
        $this->assertSame('B', $task->fresh()->title);

        $this->delete("/tasks/{$task->id}");
        $this->assertDatabaseCount('tasks', 1);
        $this->assertNotNull($task->fresh()->archived_at);
    }

    public function test_user_cannot_touch_other_users_tasks(): void
    {
        $other = User::factory()->create()->assignRole('user');
        $task = Task::create(['title' => 'Secret', 'user_id' => $other->id]);

        $this->actingAs($this->user)->get('/tasks')->assertDontSee('Secret');
        $this->actingAs($this->user)->delete("/tasks/{$task->id}")->assertForbidden();
        $this->actingAs($this->user)->put("/tasks/{$task->id}", ['title' => 'x'])->assertForbidden();
    }

    public function test_today_uses_jakarta_date_and_includes_only_unfinished_overdue_tasks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 17:15:00', 'UTC'));
        $this->taskForAgenda('Selesaikan yang terlambat', '2026-11-30');
        $this->taskForAgenda('Sudah selesai kemarin', '2026-11-30', true);
        $this->taskForAgenda('Kerjakan hari ini', '2026-12-01');
        $this->taskForAgenda('Sudah selesai hari ini', '2026-12-01', true);
        $this->taskForAgenda('Kerjakan besok', '2026-12-02');
        $this->taskForAgenda('Belum dijadwalkan', null);
        Task::factory()->for(User::factory())->create(['due_date' => '2026-12-01', 'title' => 'Agenda pengguna lain']);

        $this->actingAs($this->user)->get('/tasks?view=today')
            ->assertOk()
            ->assertSeeInOrder(['Terlambat', 'Selesaikan yang terlambat', 'Kerjakan hari ini', 'Sudah selesai hari ini'])
            ->assertDontSee('Sudah selesai kemarin')
            ->assertDontSee('Kerjakan besok')
            ->assertDontSee('Belum dijadwalkan')
            ->assertDontSee('Agenda pengguna lain')
            ->assertViewHas('counts', ['all' => 3, 'active' => 2, 'completed' => 1])
            ->assertSee('name="due_date" value="2026-12-01"', false);
    }

    public function test_upcoming_groups_tasks_by_date_before_priority_and_exact_date_keeps_search(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Jakarta'));
        $this->taskForAgenda('Laporan besok', '2026-12-02');
        $this->taskForAgenda('Rapat besok', '2026-12-02');
        $this->taskForAgenda('Laporan berikutnya', '2026-12-04')->update(['priority' => 'high']);
        $this->taskForAgenda('Laporan tanpa tanggal', null);
        $this->taskForAgenda('Selesaikan sekarang', '2026-12-01');

        $this->actingAs($this->user)->get('/tasks?view=upcoming')
            ->assertOk()
            ->assertSeeInOrder(['2 Desember 2026', 'Laporan besok', '4 Desember 2026', 'Laporan berikutnya'])
            ->assertDontSee('Laporan tanpa tanggal')
            ->assertDontSee('Selesaikan sekarang');

        $this->get('/tasks?view=date&date=2026-12-02&q=Laporan', ['X-Partial' => '1'])
            ->assertOk()
            ->assertSee('Laporan besok')
            ->assertDontSee('Rapat besok')
            ->assertDontSee('Laporan berikutnya')
            ->assertSee('name="date" value="2026-12-02"', false);

        $this->get('/tasks?view=inbox')
            ->assertOk()->assertSee('Laporan tanpa tanggal')->assertDontSee('Laporan besok');

        $this->get('/tasks?view=date&date=2026-02-30')
            ->assertOk()->assertViewHas('agendaDate', '2026-12-01');
    }

    public function test_editing_a_task_from_a_date_view_returns_to_that_date(): void
    {
        $task = $this->taskForAgenda('Rapat', '2026-12-05');
        $view = ['view' => 'date', 'date' => '2026-12-05'];
        $location = route('tasks.index', $view);

        $this->actingAs($this->user)
            ->get(route('tasks.edit', ['task' => $task, ...$view]))
            ->assertOk()->assertSee($location);

        $this->put(route('tasks.update', ['task' => $task, ...$view]), ['title' => 'Rapat dipindah', 'due_date' => '2026-12-06'])
            ->assertRedirect($location);
        $this->get($location)->assertDontSee('Rapat dipindah');
        $this->get('/tasks?view=date&date=2026-12-06')->assertSee('Rapat dipindah');
    }

    public function test_board_and_table_keep_the_current_agenda_and_filters(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Jakarta'));
        $due = $this->taskForAgenda('Rapat hari ini', '2026-12-01');
        $this->taskForAgenda('Rapat yang terlambat', '2026-11-30');
        $this->taskForAgenda('Rapat selesai', '2026-12-01', true);
        $this->taskForAgenda('Rapat besok', '2026-12-02');

        $this->actingAs($this->user)->get('/tasks?view=today&layout=board&filter=active&q=Rapat')
            ->assertOk()
            ->assertSee('aria-label="Board tugas"', false)
            ->assertSeeInOrder(['Terlambat', 'Rapat yang terlambat', 'Tenggat hari ini', 'Rapat hari ini'])
            ->assertDontSee('Rapat selesai')
            ->assertDontSee('Rapat besok')
            ->assertSee('name="layout" value="board"', false);

        $this->get('/tasks?view=today&layout=table&filter=active', ['X-Partial' => '1'])
            ->assertOk()->assertSee('<table', false)->assertSee('Rapat hari ini')->assertDontSee('Rapat selesai');

        $this->put(route('tasks.update', ['task' => $due, 'view' => 'today', 'layout' => 'table']), ['title' => 'Rapat diubah'])
            ->assertRedirect(route('tasks.index', ['view' => 'today', 'layout' => 'table']));
    }

    public function test_calendar_only_displays_the_requested_month_and_counts_tasks_without_due_dates(): void
    {
        $this->taskForAgenda('Sudah selesai di kalender', '2026-12-05', true);
        $this->taskForAgenda('Target akhir bulan', '2026-12-31', true);
        $this->taskForAgenda('Terjadwal Januari', '2027-01-01', true);
        $this->taskForAgenda('Belum punya tanggal', null, true);
        $this->taskForAgenda('Aktif di kalender', '2026-12-06');
        Task::factory()->for(User::factory())->create(['due_date' => '2026-12-05', 'title' => 'Jadwal rahasia', 'is_completed' => true]);

        $this->actingAs($this->user)->get('/tasks?layout=calendar&month=2026-12&filter=completed')
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Sudah selesai di kalender')
            ->assertSee('Target akhir bulan')
            ->assertSee('1 tugas tanpa tenggat')
            ->assertDontSee('Terjadwal Januari')
            ->assertDontSee('Aktif di kalender')
            ->assertDontSee('Jadwal rahasia')
            ->assertSee('month=2027-01');

        $this->get('/tasks?layout=calendar&month=2027-01&filter=completed')
            ->assertOk()->assertSee('Terjadwal Januari')->assertDontSee('Target akhir bulan');
    }

    private function taskForAgenda(string $title, ?string $dueDate, bool $completed = false): Task
    {
        return Task::factory()->for($this->user)->create([
            'title' => $title,
            'due_date' => $dueDate,
            'is_completed' => $completed,
        ]);
    }
}
