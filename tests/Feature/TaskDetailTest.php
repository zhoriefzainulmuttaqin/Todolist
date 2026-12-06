<?php

namespace Tests\Feature;

use App\Models\Directive;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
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
        $directive = Directive::factory()->create(['user_id' => $owner->id]);
        $task = Task::factory()->for($owner)->for($project)->create([
            'title' => 'Cek formulir',
            'description' => 'Coba semua isian yang wajib.',
            'assignee' => 'Rani',
            'due_date' => '2026-12-12',
            'directive_id' => $directive->id,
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
            ->assertSee(route('directives.show', $directive))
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

    public function test_evidence_url_is_saved_and_linked_on_the_detail_routes(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $url = 'https://example.com/results?file=final&revision=2';

        $this->actingAs($owner)->from('/tasks')->post('/tasks', [
            'title' => 'Bagikan hasil pengujian',
            'evidence_url' => $url,
        ])->assertRedirect('/tasks');

        $task = $owner->tasks()->sole();
        $this->assertSame($url, $task->evidence_url);
        $this->assertSame(['before' => null, 'after' => $url], $task->activities()->sole()->changes['evidence_url']);
        $link = 'href="'.e($url).'"';
        $this->get("/tasks/{$task->id}", ['X-Task-Detail' => '1'])->assertOk()->assertSee($link, false);
        $this->get("/tasks/{$task->id}")->assertOk()->assertSee($link, false);
        $this->get("/tasks/{$task->id}/edit")->assertOk()->assertSee('value="'.e($url).'"', false);
    }

    public function test_evidence_url_is_preserved_if_omitted_and_cleared_if_empty(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Periksa hasil pengujian']);
        $url = 'http://example.com/results';

        $this->actingAs($owner)->put("/tasks/{$task->id}", ['title' => $task->title, 'evidence_url' => $url])
            ->assertRedirect('/tasks');
        $this->assertSame($url, $task->fresh()->evidence_url);

        $this->put("/tasks/{$task->id}", ['title' => 'Periksa revisi hasil pengujian'])->assertRedirect('/tasks');
        $this->assertSame($url, $task->fresh()->evidence_url);

        $this->put("/tasks/{$task->id}", ['title' => 'Periksa revisi hasil pengujian', 'evidence_url' => ''])
            ->assertRedirect('/tasks');
        $this->assertNull($task->fresh()->evidence_url);
        $this->assertSame(['before' => $url, 'after' => null], $task->activities()->latest('id')->firstOrFail()->changes['evidence_url']);
        $this->get("/tasks/{$task->id}")->assertOk()->assertDontSee($url);
    }

    #[TestWith(['ftp://example.com/results'])]
    #[TestWith(['file:///tmp/results'])]
    public function test_evidence_url_requires_http_or_https(string $url): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Judul sebelumnya']);

        $this->actingAs($owner)->putJson("/tasks/{$task->id}", [
            'title' => 'Perbarui judul',
            'evidence_url' => $url,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('evidence_url')
            ->assertJsonPath('errors.evidence_url.0', 'Masukkan tautan bukti dengan alamat HTTP atau HTTPS yang valid.');

        $this->assertSame('Judul sebelumnya', $task->fresh()->title);
    }

    public function test_evidence_url_cannot_exceed_2048_characters(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $prefix = 'https://example.com/';

        $this->actingAs($owner)->postJson('/tasks', [
            'title' => 'Bagikan hasil pengujian',
            'evidence_url' => $prefix.str_repeat('a', 2049 - strlen($prefix)),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('evidence_url')
            ->assertJsonPath('errors.evidence_url.0', 'Tautan bukti maksimal 2048 karakter.');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_edit_form_redisplays_the_saved_link_after_malformed_evidence_input(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $savedUrl = 'https://example.com/saved-results';
        $task = Task::factory()->for($owner)->create(['title' => 'Bagikan hasil pengujian', 'evidence_url' => $savedUrl]);
        $editUrl = route('tasks.edit', $task);

        $this->actingAs($owner)->from($editUrl)->put(route('tasks.update', $task), [
            'title' => $task->title,
            'evidence_url' => ['https://example.com/malformed-input'],
        ])->assertRedirect($editUrl)->assertSessionHasErrors('evidence_url');

        $this->get($editUrl)->assertOk()
            ->assertSee('value="'.$savedUrl.'"', false)
            ->assertDontSee('https://example.com/malformed-input');
        $this->assertSame($savedUrl, $task->fresh()->evidence_url);
    }

    public function test_edit_form_keeps_an_intentionally_cleared_link_when_another_field_is_invalid(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $savedUrl = 'https://example.com/saved-results';
        $task = Task::factory()->for($owner)->create(['title' => 'Bagikan hasil pengujian', 'evidence_url' => $savedUrl]);
        $editUrl = route('tasks.edit', $task);

        $this->actingAs($owner)->from($editUrl)->put(route('tasks.update', $task), [
            'title' => '',
            'evidence_url' => '',
        ])->assertRedirect($editUrl)->assertSessionHasErrors('title');

        $this->get($editUrl)->assertOk()
            ->assertSee('name="evidence_url"', false)
            ->assertDontSee($savedUrl);
        $this->assertSame($savedUrl, $task->fresh()->evidence_url);
    }
}
