<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_owner_can_open_the_modal_detail_and_the_fallback_page(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $project = Project::factory()->for($owner)->create(['name' => 'Rilis situs']);
        $task = Task::factory()->for($owner)->for($project)->create([
            'title' => 'Cek formulir',
            'description' => 'Coba semua isian yang wajib.',
            'assignee' => 'Rani',
            'due_date' => '2026-12-12',
        ]);
        $url = "/tasks/{$task->id}?project={$project->id}&layout=board&from=tasks";

        $this->actingAs($owner)->get($url, ['X-Task-Detail' => '1'])
            ->assertOk()
            ->assertViewIs('tasks._detail')
            ->assertSee('data-task-detail-panel', false)
            ->assertSeeText('Cek formulir')
            ->assertSeeText('Coba semua isian yang wajib.')
            ->assertSeeText('Rilis situs')
            ->assertSeeText('Rani')
            ->assertSeeText('12 Desember 2026');

        $this->get($url)->assertOk()->assertViewIs('tasks.show')
            ->assertSeeText('Cek formulir')
            ->assertSee(route('tasks.index', ['layout' => 'board', 'project' => $project->id]));
    }

    public function test_detail_routes_require_login_and_personal_ownership(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create(['name' => 'Rani'])->assignRole('user');
        $task = Task::factory()->for($owner)->create([
            'title' => 'Tugas pribadi',
            'assignee' => $pic->name,
            'assigned_user_id' => $pic->id,
        ]);

        $this->get("/tasks/{$task->id}")->assertRedirect(route('login'));
        $this->actingAs($pic)->get("/tasks/{$task->id}", ['X-Task-Detail' => '1'])->assertForbidden();
    }
}
