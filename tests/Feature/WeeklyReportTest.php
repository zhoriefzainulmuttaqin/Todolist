<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_report_counts_recorded_completions_once_in_the_jakarta_week(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04T05:00:00Z'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create()->assignRole('superadmin');
        $other = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner, 'user')->create(['title' => 'Restore tervalidasi']);
        $previous = Task::factory()->for($owner, 'user')->create(['title' => 'Selesai pekan lalu']);
        $next = Task::factory()->for($owner, 'user')->create(['title' => 'Selesai pekan depan']);
        $private = Task::factory()->for($other, 'user')->create(['title' => 'Pekerjaan akun lain']);
        $this->recordCompletion($task, '2026-11-29 17:00:00');
        $this->recordCompletion($task, '2026-12-03 03:00:00');
        $task->forceFill(['archived_at' => now()])->save();
        $this->recordCompletion($previous, '2026-11-29 16:59:59');
        $this->recordCompletion($next, '2026-12-06 17:00:00');
        $this->recordCompletion($private, '2026-12-01 00:00:00');

        $response = $this->actingAs($owner)->get('/reports/weekly');

        $response->assertOk()
            ->assertSee('Restore tervalidasi')
            ->assertDontSee('Selesai pekan lalu')
            ->assertDontSee('Selesai pekan depan')
            ->assertDontSee('Pekerjaan akun lain');
        $this->assertSame([$task->id], $response->viewData('completed')->pluck('task_id')->all());
        $this->assertStringContainsString('Restore tervalidasi', $response->viewData('summary'));
        $this->get('/reports/weekly?date=2026-11-28')->assertOk()->assertSee('Selesai pekan lalu')
            ->assertDontSee('Restore tervalidasi');
    }

    public function test_weekly_report_shows_open_work_and_plans_from_due_and_follow_up_dates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04T05:00:00Z'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create()->assignRole('user');
        $waiting = Task::factory()->for($owner, 'user')->create([
            'title' => 'Tunggu hasil pengujian',
            'status' => 'waiting',
            'assignee' => 'Tim eksternal',
            'follow_up_date' => '2026-12-08',
            'follow_up_note' => 'Minta hasil dari vendor',
        ]);
        $decision = Task::factory()->for($owner, 'user')->create([
            'title' => 'Putuskan jadwal rilis',
            'work_type' => 'decision',
            'due_date' => '2026-12-10',
        ]);
        Task::factory()->for($owner, 'user')->create([
            'title' => 'Selesai tanpa catatan minggu ini',
            'status' => 'done',
            'work_type' => 'decision',
            'due_date' => '2026-12-08',
        ]);
        Task::factory()->for($owner, 'user')->create([
            'title' => 'Dikerjakan pada pekan setelahnya',
            'due_date' => '2026-12-14',
        ]);

        $response = $this->actingAs($owner)->get('/reports/weekly');

        $response->assertOk()->assertDontSee('Selesai tanpa catatan minggu ini')
            ->assertDontSee('Dikerjakan pada pekan setelahnya');
        $this->assertSame([$waiting->id], $response->viewData('waiting')->modelKeys());
        $this->assertSame([$decision->id], $response->viewData('decisions')->modelKeys());
        $this->assertSame([$waiting->id, $decision->id], $response->viewData('nextWeekTasks')->modelKeys());
        $this->assertStringContainsString('Minta hasil dari vendor', $response->viewData('summary'));
        $this->assertStringContainsString('Tim eksternal', $response->viewData('summary'));
    }

    public function test_weekly_report_enforces_access_to_tasks(): void
    {
        $this->get('/reports/weekly')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/reports/weekly')->assertForbidden();
    }

    private function recordCompletion(Task $task, string $createdAt): void
    {
        $task->activities()->make([
            'actor_id' => $task->user_id,
            'actor_name' => 'Pemilik tugas',
            'channel' => 'web',
            'action' => 'status_changed',
            'changes' => ['status' => ['before' => 'in_progress', 'after' => 'done']],
        ])->forceFill(['created_at' => $createdAt])->save();
    }
}
