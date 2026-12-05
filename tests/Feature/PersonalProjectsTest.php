<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_create_separate_projects_and_move_an_existing_task(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Periksa dokumen awal']);

        $this->actingAs($owner)->post('/projects', ['name' => 'Peremajaan web'])->assertRedirect();
        $web = $owner->projects()->where('name', 'Peremajaan web')->firstOrFail();
        $this->post('/projects', ['name' => 'Operasional'])->assertRedirect();
        $operations = $owner->projects()->where('name', 'Operasional')->firstOrFail();

        $this->post(route('tasks.store'), [
            'title' => 'Cek rilis halaman web',
            'project_id' => $web->id,
        ])->assertRedirect();

        $this->put(route('tasks.update', $task), [
            'title' => $task->title,
            'project_id' => $operations->id,
            'assignee' => 'Rani',
        ])->assertRedirect();

        $this->get(route('tasks.index', ['project' => $web->id, 'layout' => 'board']))
            ->assertOk()
            ->assertSeeText('Cek rilis halaman web')
            ->assertDontSeeText('Periksa dokumen awal');

        $this->get(route('tasks.index', ['project' => $operations->id]))
            ->assertOk()
            ->assertSeeText('Periksa dokumen awal')
            ->assertSeeText('Rani')
            ->assertDontSeeText('Cek rilis halaman web');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'user_id' => $owner->id, 'project_id' => $operations->id]);
    }

    public function test_another_users_project_cannot_be_opened_or_used_for_a_task(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $other = User::factory()->create()->assignRole('superadmin');

        $this->actingAs($owner)->post('/projects', ['name' => 'Proyek pemilik'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();

        $this->actingAs($other)->get('/projects')->assertOk()->assertDontSeeText($project->name);
        $this->get(route('tasks.index', ['project' => $project->id]))->assertNotFound();
        $this->post(route('tasks.store'), ['title' => 'Coba proyek milik akun lain', 'project_id' => $project->id])
            ->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('tasks', ['title' => 'Coba proyek milik akun lain']);
    }

    public function test_ai_can_save_to_an_owned_project_without_reusing_a_draft_from_another_project(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $payload = [
            'title' => 'Ringkasan pekerjaan',
            'summary' => 'Daftar pekerjaan dari percakapan.',
            'tasks' => [['title' => 'Hubungi vendor', 'stage' => 'Persiapan', 'assignee' => 'Rani']],
            'publish_now' => true,
        ];

        $this->actingAs($owner)->post('/projects', ['name' => 'Website'])->assertRedirect();
        $project = $owner->projects()->firstOrFail();
        $other = Project::factory()->create();
        $token = $owner->issueApiToken();

        $this->withToken($token)->postJson(route('api.directives.store'), $payload)
            ->assertCreated()->assertJsonPath('created_count', 1);
        $this->postJson(route('api.directives.store'), $payload + ['project_id' => $project->id])
            ->assertCreated()->assertJsonPath('created_count', 1);
        $this->postJson(route('api.directives.store'), $payload + ['project_id' => $project->id])
            ->assertOk()->assertJsonPath('created_count', 0);
        $this->postJson(route('api.directives.store'), $payload + ['project_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('project_id');

        $this->assertDatabaseHas('tasks', [
            'user_id' => $owner->id, 'project_id' => $project->id, 'title' => 'Hubungi vendor', 'assignee' => 'Rani',
        ]);
        $this->assertSame(2, $owner->tasks()->count());
    }

    public function test_web_import_from_a_project_remembers_its_destination_until_publish(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $project = Project::factory()->for($owner)->create(['name' => 'Arsip vendor']);

        $this->actingAs($owner)->get(route('directives.create', ['project' => $project->id]))
            ->assertOk()->assertSeeText($project->name);

        $this->post(route('directives.store'), [
            'project_id' => $project->id,
            'payload' => json_encode([
                'title' => 'Tindak lanjut vendor',
                'summary' => 'Daftar langkah pemeriksaan.',
                'tasks' => [['title' => 'Periksa arsip', 'stage' => 'Verifikasi']],
            ], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $directive = $owner->directives()->sole();
        $this->post(route('directives.publish', $directive), ['version' => $directive->draft_version])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'user_id' => $owner->id, 'project_id' => $project->id, 'title' => 'Periksa arsip',
        ]);
    }

    public function test_pic_and_platform_role_do_not_grant_task_access(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $pic = User::factory()->create(['name' => 'Rani'])->assignRole('user');
        $admin = User::factory()->create()->assignRole('superadmin');
        $task = Task::factory()->for($owner)->create([
            'title' => 'Catatan khusus pemilik',
            'assignee' => $pic->name,
            'assigned_user_id' => $pic->id,
        ]);

        $this->actingAs($owner)->get(route('tasks.index'))->assertOk()->assertSeeText($task->title);
        foreach ([$pic, $admin] as $viewer) {
            $this->actingAs($viewer)->get(route('tasks.index'))->assertOk()->assertDontSeeText($task->title);
            $this->get(route('tasks.history', $task))->assertForbidden();
            $this->patch(route('tasks.status', $task), ['status' => Task::STATUS_DONE])->assertForbidden();
        }

        $this->assertSame(Task::STATUS_TODO, $task->fresh()->status);
    }
}
