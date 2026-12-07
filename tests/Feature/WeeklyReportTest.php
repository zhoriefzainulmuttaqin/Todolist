<?php

namespace Tests\Feature;

use App\Models\Project;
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

    public function test_weekly_report_filters_all_sections_and_preserves_the_project_and_week_in_navigation(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04T05:00:00Z'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create()->assignRole('user');
        $project = Project::factory()->for($owner)->create(['name' => 'Rilis portal']);
        $otherProject = Project::factory()->for($owner)->create(['name' => 'Pembaruan kantor']);
        foreach ([$project, $otherProject] as $taskProject) {
            $completed = Task::factory()->for($owner)->for($taskProject)->create([
                'title' => 'Penyelesaian '.$taskProject->name,
                'status' => Task::STATUS_DONE,
            ]);
            $this->recordCompletion($completed, '2026-11-24 03:00:00');
            Task::factory()->for($owner)->for($taskProject)->create([
                'title' => 'Tugas terbuka '.$taskProject->name,
                'status' => Task::STATUS_WAITING,
                'work_type' => 'decision',
                'follow_up_date' => '2026-12-03',
            ]);
        }
        $unassigned = Task::factory()->for($owner)->create([
            'title' => 'Tugas di luar proyek',
            'status' => Task::STATUS_WAITING,
        ]);

        $response = $this->actingAs($owner)->get("/reports/weekly?date=2026-11-25&project={$project->id}");

        $response->assertOk()->assertSee('Semua proyek')->assertSee($otherProject->name)
            ->assertSee('Penyelesaian Rilis portal')
            ->assertDontSee('Penyelesaian Pembaruan kantor')
            ->assertDontSee('Tugas terbuka Pembaruan kantor')
            ->assertDontSee($unassigned->title)
            ->assertSee('value="'.$project->id.'" selected', false)
            ->assertSee(route('reports.weekly', ['date' => '2026-11-16', 'project' => $project->id]))
            ->assertSee(route('reports.weekly', ['date' => '2026-11-30', 'project' => $project->id]))
            ->assertSee(route('reports.weekly', ['project' => $project->id]))
            ->assertSee('type="hidden" name="project" value="'.$project->id.'"', false)
            ->assertSee('type="hidden" name="date" value="2026-11-23"', false);
        foreach (['waiting', 'decisions', 'nextWeekTasks'] as $section) {
            $this->assertSame(['Tugas terbuka Rilis portal'], $response->viewData($section)->pluck('title')->all());
        }
        $this->assertStringContainsString('Penyelesaian Rilis portal', $response->viewData('summary'));
        $this->assertStringNotContainsString('Pembaruan kantor', $response->viewData('summary'));
        $this->get('/reports/weekly?date=2026-11-23&project=')->assertOk()
            ->assertSee('Penyelesaian Rilis portal')
            ->assertSee('Penyelesaian Pembaruan kantor')
            ->assertSee($unassigned->title);
    }

    public function test_weekly_report_rejects_foreign_projects_and_hides_their_data_in_the_default_report(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create()->assignRole('superadmin');
        $other = User::factory()->create()->assignRole('user');
        $project = Project::factory()->for($other)->create(['name' => 'Riset pribadi akun lain']);
        $url = 'https://example.com/private-evidence';
        $this->actingAs($other)->from('/tasks')->post('/tasks', [
            'title' => 'Tugas pribadi akun lain',
            'project_id' => $project->id,
            'status_change' => Task::STATUS_WAITING,
            'evidence_url' => $url,
        ])->assertRedirect('/tasks');

        $this->actingAs($owner)->get("/reports/weekly?project={$project->id}")
            ->assertNotFound()->assertDontSee($project->name)->assertDontSee($url);
        $this->get('/reports/weekly?project[]=1')->assertNotFound();
        $this->get('/reports/weekly')->assertOk()
            ->assertDontSee($project->name)->assertDontSee('Tugas pribadi akun lain')->assertDontSee($url);
    }

    public function test_weekly_report_displays_and_copies_evidence_for_completed_and_open_tasks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04T05:00:00Z'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create()->assignRole('user');
        $completedEvidence = 'https://example.com/results?file=final&revision=2';
        $openEvidence = 'https://example.com/decisions/draft';
        $this->actingAs($owner)->from('/tasks')->post('/tasks', [
            'title' => 'Verifikasi hasil uji',
            'status_change' => Task::STATUS_DONE,
            'evidence_url' => $completedEvidence,
        ])->assertRedirect('/tasks');
        $this->post('/tasks', [
            'title' => 'Putuskan hasil uji',
            'work_type' => 'decision',
            'evidence_url' => $openEvidence,
        ])->assertRedirect('/tasks');

        $response = $this->get('/reports/weekly');

        $response->assertOk()
            ->assertSee('href="'.e($completedEvidence).'"', false)
            ->assertSee('href="'.e($openEvidence).'"', false)
            ->assertSee(e($completedEvidence), false)
            ->assertDontSee($completedEvidence, false);
        $this->assertStringContainsString($completedEvidence, $response->viewData('summary'));
        $this->assertStringContainsString($openEvidence, $response->viewData('summary'));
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
