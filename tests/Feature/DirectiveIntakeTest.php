<?php

namespace Tests\Feature;

use App\Models\Directive;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DirectiveIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_http_mcp_stages_one_owner_only_draft_and_api_retry_reuses_it(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();

        $this->withToken($token)->postJson('/mcp/todo', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-11-25',
                'capabilities' => (object) [],
                'clientInfo' => ['name' => 'Todo AI test', 'version' => '1.0'],
            ],
        ])->assertOk()->assertJsonPath('result.protocolVersion', '2025-11-25');

        $this->withHeader('MCP-Protocol-Version', '2025-11-25')
            ->postJson('/mcp/todo', [
                'jsonrpc' => '2.0',
                'id' => 2,
                'method' => 'tools/list',
            ])->assertOk()->assertJsonFragment(['name' => 'save_directive']);

        $result = $this->postJson('/mcp/todo', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => ['name' => 'save_directive', 'arguments' => $this->directive()],
        ])->assertOk()
            ->assertJsonPath('result.structuredContent.created_count', 0)
            ->assertJsonPath('result.structuredContent.status', 'draft');

        $id = $result->json('result.structuredContent.id');

        $this->withToken($token)->postJson('/api/ai/directives', $this->directive())
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('created_count', 0)
            ->assertJsonPath('status', 'draft');

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 0);
        $this->app['auth']->forgetGuards();
        $this->postJson("/directives/{$id}/publish", ['version' => 1])->assertUnauthorized();
        $this->assertSame(url("/directives/{$id}/review"), $result->json('result.structuredContent.url'));

        $this->actingAs($user)->get("/directives/{$id}/review")
            ->assertOk()->assertSeeInOrder(['Rangkuman', 'Data awal belum lengkap', 'Periode awal perlu dipastikan', 'Tahap 1', 'Maya', 'Dua laporan']);

        $other = User::factory()->create()->assignRole('user');
        $this->actingAs($other)->get("/directives/{$id}/review")->assertNotFound();
        $this->postJson("/directives/{$id}/publish", ['version' => 1])->assertNotFound();
    }

    public function test_api_rejects_missing_authorization_and_invalid_batches_without_partial_writes(): void
    {
        $direct = $this->directive() + ['publish_now' => true];
        $this->postJson('/api/ai/directives', $direct)->assertUnauthorized();

        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();
        $invalid = $direct;
        $invalid['tasks'][1]['due_date'] = '2026-02-30';

        $this->withToken($token)->postJson('/api/ai/directives', $invalid)
            ->assertUnprocessable()->assertJsonValidationErrors('tasks.1.due_date');

        $user->syncRoles([]);
        $user->givePermissionTo('mcp.use');
        $this->withToken($token)->postJson('/api/ai/directives', $direct)->assertForbidden();
        $this->assertDatabaseCount('directives', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_direct_intake_requires_a_json_boolean_for_publish_now(): void
    {
        $user = User::factory()->create()->assignRole('user');

        $this->withToken($user->issueApiToken())
            ->postJson('/api/ai/directives', $this->directive() + ['publish_now' => 'true'])
            ->assertUnprocessable()->assertJsonValidationErrors('publish_now');

        $this->assertDatabaseCount('directives', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_gpt_action_schema_and_create_response_match(): void
    {
        $this->getJson('/integrations/openapi.json')
            ->assertOk()
            ->assertJsonFragment(['operationId' => 'saveDirective'])
            ->assertJsonFragment(['scheme' => 'bearer'])
            ->assertJsonFragment(['required' => ['title', 'stage']])
            ->assertJsonPath('paths./api/ai/directives.post.requestBody.content.application/json.schema.properties.publish_now.type', 'boolean')
            ->assertJsonPath('components.schemas.SavedDirective.properties.created_count.maximum', 50)
            ->assertJsonPath('components.schemas.SavedDirective.properties.status.enum', ['draft', 'published']);

        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();

        $result = $this->withToken($token)->postJson('/api/ai/directives', $this->directive())
            ->assertCreated()->assertJsonPath('created_count', 0)->assertJsonPath('status', 'draft');

        $this->assertSame(url('/directives/'.$result->json('id').'/review'), $result->json('url'));
        $user->issueApiToken();
        $this->postJson('/api/ai/directives', $this->directive())->assertUnauthorized();
    }

    public function test_gpt_action_publishes_chat_tasks_and_a_retry_through_mcp_reuses_the_batch(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $direct = $this->directive() + ['publish_now' => true];

        $result = $this->withToken($user->issueApiToken())->postJson('/api/ai/directives', $direct)
            ->assertCreated()->assertJsonPath('status', 'published')->assertJsonPath('created_count', 2);
        $id = $result->json('id');

        $this->assertSame(url("/directives/{$id}"), $result->json('url'));
        $this->postJson('/mcp/todo', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'save_directive', 'arguments' => $direct],
        ])->assertOk()
            ->assertJsonPath('result.structuredContent.id', $id)
            ->assertJsonPath('result.structuredContent.status', 'published')
            ->assertJsonPath('result.structuredContent.created_count', 0);

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id, 'directive_id' => $id, 'title' => 'Cocokkan mutasi',
            'assignee' => 'Maya', 'assigned_user_id' => null,
            'source' => 'ai', 'category' => 'SSBO B2B',
        ]);
        $this->assertSame('2026-12-02', $user->tasks()->where('title', 'Cocokkan mutasi')->firstOrFail()->due_date?->toDateString());
        $this->assertDatabaseHas('tasks', ['directive_id' => $id, 'title' => 'Susun laporan Seller', 'due_date' => null, 'assignee' => null]);
        $this->assertDatabaseHas('task_activities', ['actor_id' => $user->id, 'channel' => 'api', 'action' => 'created']);
        $this->actingAs($user)->get("/directives/{$id}")->assertOk()
            ->assertSee('Periode awal perlu dipastikan')
            ->assertSeeInOrder(['Cocokkan mutasi', 'Susun laporan Seller']);
    }

    public function test_publishing_chat_tasks_normalizes_combined_pic_names(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $payload = $this->directive() + ['publish_now' => true];
        $payload['tasks'] = [[
            'title' => 'Tinjau hasil',
            'stage' => 'Verifikasi',
            'assignee' => 'Maya dan Putri, dan tim terkait',
        ]];

        $this->withToken($user->issueApiToken())->postJson('/api/ai/directives', $payload)
            ->assertCreated()->assertJsonPath('created_count', 1);

        $task = $user->tasks()->sole();
        $this->assertSame('Maya, Putri', $task->picName());
        $this->assertNull($task->assigned_user_id);
    }

    public function test_mcp_can_publish_an_unchanged_draft_from_the_same_chat(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->withToken($user->issueApiToken());
        $id = $this->postJson('/api/ai/directives', $this->directive() + ['publish_now' => false])
            ->assertCreated()->assertJsonPath('status', 'draft')->json('id');

        $this->postJson('/mcp/todo', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'save_directive', 'arguments' => $this->directive() + ['publish_now' => true]],
        ])->assertOk()
            ->assertJsonPath('result.structuredContent.id', $id)
            ->assertJsonPath('result.structuredContent.status', 'published')
            ->assertJsonPath('result.structuredContent.created_count', 2);

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('task_activities', ['actor_id' => $user->id, 'channel' => 'mcp', 'action' => 'created']);
    }

    public function test_direct_intake_preserves_a_draft_the_owner_has_edited(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->withToken($user->issueApiToken());
        $id = $this->postJson('/api/ai/directives', $this->directive())->assertCreated()->json('id');
        $draft = $this->editableDirective();
        $draft['tasks'][0]['title'] = 'Tugas hasil tinjauan';
        $draft['tasks'][1]['selected'] = false;
        $this->actingAs($user)->patch("/directives/{$id}/review", $draft)->assertRedirect();

        $this->postJson('/api/ai/directives', $this->directive() + ['publish_now' => true])
            ->assertOk()->assertJsonPath('id', $id)->assertJsonPath('status', 'draft')->assertJsonPath('created_count', 0);

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 0);
        $this->get("/directives/{$id}/review")->assertOk()->assertSee('Tugas hasil tinjauan')->assertSee('Tidak disertakan');
    }

    public function test_fenced_paste_publishes_only_selected_edited_tasks_after_confirmation(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->actingAs($user)->from('/directives/import')
            ->post('/directives/import', ['payload' => 'bukan JSON'])->assertSessionHasErrors('payload');

        $json = json_encode($this->directive() + ['publish_now' => true], JSON_THROW_ON_ERROR);
        $result = $this->post('/directives/import', ['payload' => "\x60\x60\x60json\n{$json}\n\x60\x60\x60"])->assertRedirect();
        $directive = $user->directives()->firstOrFail();
        $location = "/directives/{$directive->id}";
        $result->assertRedirect($location.'/review');
        $this->assertDatabaseCount('tasks', 0);
        $this->get($location.'/review?edit=1')->assertOk()
            ->assertSee('name="tasks[0][selected]"', false)
            ->assertSee('Simpan dan tinjau');

        $draft = $this->editableDirective();
        $draft['title'] = 'Rekonsiliasi tahap pertama';
        $draft['tasks'][0]['title'] = 'Cocokkan mutasi bank';
        $draft['tasks'][1]['selected'] = false;
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $this->post('/directives/import', ['payload' => $json])->assertRedirect($location.'/review');
        $this->assertDatabaseCount('tasks', 0);
        $this->get($location.'/review')->assertOk()->assertSee('Cocokkan mutasi bank')->assertSee('Tidak disertakan');

        $this->post($location.'/publish', ['version' => 2])->assertRedirect($location);
        $task = $user->tasks()->firstOrFail();
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id, 'directive_id' => $directive->id, 'title' => 'Cocokkan mutasi bank',
            'assignee' => 'Maya', 'stage' => 'Tahap 1', 'source' => 'ai',
        ]);
        $this->assertDatabaseHas('task_activities', ['task_id' => $task->id, 'channel' => 'web', 'action' => 'created']);

        $this->from($location)->patch(route('tasks.toggle', $task))->assertRedirect($location);
        $this->get($location)->assertSee('1 dari 1 selesai')->assertSee('02 Des 2026');
        $this->get('/directives')->assertSee('Rekonsiliasi tahap pertama');
        $this->get('/directives/import')->assertSee('Salin prompt');
    }

    public function test_stale_draft_requests_cannot_overwrite_or_duplicate_published_tasks(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();
        $id = $this->withToken($token)->postJson('/api/ai/directives', $this->directive())->assertCreated()->json('id');
        $this->actingAs($user)->patch("/directives/{$id}/review", $this->editableDirective())
            ->assertRedirect("/directives/{$id}/review");

        $this->patchJson("/directives/{$id}/review", ['title' => 'Perubahan usang'] + $this->editableDirective())->assertConflict();
        $this->postJson("/directives/{$id}/publish", ['version' => 1])->assertConflict();
        $this->assertDatabaseCount('tasks', 0);

        $this->post("/directives/{$id}/publish", ['version' => 2])->assertRedirect("/directives/{$id}");
        $this->post("/directives/{$id}/publish", ['version' => 2])->assertRedirect("/directives/{$id}");
        $this->withToken($token)->postJson('/api/ai/directives', $this->directive())
            ->assertOk()->assertJsonPath('id', $id)->assertJsonPath('status', 'published')->assertJsonPath('created_count', 0);

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('directives', ['id' => $id, 'title' => 'Rekonsiliasi dana B2B', 'intake_channel' => 'api']);
    }

    public function test_invalid_draft_edits_leave_the_previously_reviewable_batch_intact(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->actingAs($user)->post('/directives/import', ['payload' => json_encode($this->directive(), JSON_THROW_ON_ERROR)]);
        $id = $user->directives()->firstOrFail()->id;
        $draft = $this->editableDirective();
        $draft['tasks'][0]['title'] = 'Perubahan yang belum valid';
        $draft['tasks'][1]['due_date'] = '2026-02-30';

        $this->patchJson("/directives/{$id}/review", $draft)
            ->assertUnprocessable()->assertJsonValidationErrors('tasks.1.due_date');

        $this->assertDatabaseCount('tasks', 0);
        $this->post("/directives/{$id}/publish", ['version' => 1])->assertRedirect("/directives/{$id}");
        $this->assertDatabaseHas('tasks', ['directive_id' => $id, 'title' => 'Cocokkan mutasi']);
        $this->assertDatabaseMissing('tasks', ['directive_id' => $id, 'title' => 'Perubahan yang belum valid']);
    }

    public function test_revision_keeps_retained_task_progress_and_archives_a_deselected_task(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $assignee = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $user->id, 'title' => 'Arahan terbit']);
        $retained = Task::factory()->create([
            'user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Cocokkan mutasi', 'stage' => 'Tahap 1',
        ]);
        $removed = Task::factory()->create([
            'user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Susun laporan Seller', 'stage' => 'Dua laporan',
        ]);
        $location = "/directives/{$directive->id}";
        $this->actingAs($user)->get($location)->assertOk()->assertSee('Arahan terbit');
        $this->post($location.'/revision')->assertRedirect($location.'/review');
        $retained->forceFill(['assigned_user_id' => $assignee->id])->save();
        $this->from($location)->patch(route('tasks.toggle', $retained))->assertRedirect($location);
        $previousActivity = $retained->activities()->latest('id')->firstOrFail();

        $draft = $this->editableDirective();
        $draft['tasks'][0]['task_id'] = $retained->id;
        $draft['tasks'][0]['title'] = 'Cocokkan mutasi bank';
        $draft['tasks'][1]['task_id'] = $removed->id;
        $draft['tasks'][1]['selected'] = false;
        $draft['new_task'] = ['title' => 'Cocokkan mutasi', 'stage' => 'Verifikasi'];
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $this->get($location.'/review')->assertOk()->assertSee('Akan ditambahkan')->assertSee('Akan diubah')->assertSee('Akan diarsipkan');
        $this->get($location)->assertSee('Arahan terbit')->assertDontSee('Cocokkan mutasi bank');

        $this->post($location.'/publish', ['version' => 2])->assertRedirect($location);

        $this->assertDatabaseHas('tasks', [
            'id' => $retained->id, 'directive_id' => $directive->id, 'title' => 'Cocokkan mutasi bank',
            'assignee' => $draft['tasks'][0]['assignee'], 'assigned_user_id' => null, 'status' => 'done', 'is_completed' => true, 'archived_at' => null,
        ]);
        $this->assertModelExists($previousActivity);
        $this->assertNotNull($removed->refresh()->archived_at);
        $this->assertDatabaseHas('task_activities', ['task_id' => $removed->id, 'channel' => 'web', 'action' => 'archived']);
        $this->assertDatabaseHas('tasks', ['directive_id' => $directive->id, 'title' => 'Cocokkan mutasi', 'stage' => 'Verifikasi']);
        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 3);
        $this->get($location)->assertOk()->assertSee('Cocokkan mutasi bank')->assertDontSee('Susun laporan Seller');
    }

    public function test_revision_rejects_an_unrelated_task_id_even_when_the_user_owns_it(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $user->id]);
        $retained = Task::factory()->create(['user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Tugas arahan', 'stage' => 'Tahap 1']);
        $unrelated = Task::factory()->create(['user_id' => $user->id, 'title' => 'Tugas terpisah']);
        $this->actingAs($user)->post("/directives/{$directive->id}/revision")->assertRedirect("/directives/{$directive->id}/review");
        $draft = $this->editableDirective();
        $draft['tasks'] = [['task_id' => $unrelated->id] + $draft['tasks'][0]];

        $this->patchJson("/directives/{$directive->id}/review", $draft)
            ->assertUnprocessable()->assertJsonValidationErrors('tasks.0.task_id');

        $this->assertDatabaseHas('tasks', ['id' => $retained->id, 'directive_id' => $directive->id, 'title' => $retained->title]);
        $this->assertDatabaseHas('tasks', ['id' => $unrelated->id, 'directive_id' => null, 'title' => $unrelated->title]);
    }

    #[TestWith([50], 'at the intake limit')]
    #[TestWith([51], 'above the intake limit after restoring a task')]
    public function test_full_revision_allows_a_task_replacement_within_its_existing_capacity(int $activeTaskCount): void
    {
        $user = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $user->id]);
        $tasks = Task::factory()->count($activeTaskCount)->create([
            'user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Tugas terbit', 'stage' => 'Tahap 1',
        ]);
        $restored = $tasks->last();
        $location = "/directives/{$directive->id}";

        $this->actingAs($user)->delete(route('tasks.destroy', $restored))->assertRedirect();
        $this->patch(route('tasks.restore', $restored))->assertRedirect();
        $this->post($location.'/revision')->assertRedirect($location.'/review');
        $draft = [
            'version' => 1,
            'title' => $directive->title,
            'summary' => $directive->summary,
            'tasks' => $tasks->map(fn (Task $task): array => [
                'task_id' => $task->id, 'title' => $task->title, 'stage' => $task->stage, 'selected' => true,
            ])->all(),
            'new_task' => ['title' => 'Tugas pengganti', 'stage' => 'Verifikasi'],
        ];

        $this->patchJson($location.'/review', $draft)->assertUnprocessable()->assertJsonValidationErrors('tasks');

        $draft['tasks'][0]['selected'] = false;
        $this->from($location.'/review?edit=1')->patch($location.'/review', $draft)
            ->assertRedirect($location.'/review')->assertSessionHasNoErrors();
        $this->get($location.'/review?edit=1')->assertOk()->assertSee('name="new_task[title]"', false);
        $this->post($location.'/publish', ['version' => 2])->assertRedirect($location);

        $this->assertSame($activeTaskCount, $directive->tasks()->active()->count());
        $this->assertNotNull($tasks->first()->refresh()->archived_at);
        $this->assertNull($restored->refresh()->archived_at);
        $this->assertDatabaseHas('tasks', ['directive_id' => $directive->id, 'title' => 'Tugas pengganti', 'archived_at' => null]);
    }

    public function test_revision_rolls_back_published_changes_when_a_task_cannot_be_archived(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $user->id, 'title' => 'Arahan lama']);
        $retained = Task::factory()->create(['user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Tugas sebelumnya', 'stage' => 'Tahap 1']);
        $removed = Task::factory()->create(['user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Tugas kedua', 'stage' => 'Dua laporan']);
        $location = "/directives/{$directive->id}";
        $this->actingAs($user)->post($location.'/revision')->assertRedirect($location.'/review');
        $draft = $this->editableDirective();
        $draft['tasks'][0]['task_id'] = $retained->id;
        $draft['tasks'][1]['task_id'] = $removed->id;
        $draft['tasks'][1]['selected'] = false;
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $user->syncRoles([])->givePermissionTo(['tasks.view', 'tasks.create', 'tasks.update']);

        $this->postJson($location.'/publish', ['version' => 2])->assertForbidden();

        $this->assertDatabaseHas('directives', ['id' => $directive->id, 'title' => 'Arahan lama', 'draft_version' => 2]);
        $this->assertDatabaseHas('tasks', ['id' => $retained->id, 'title' => $retained->title, 'archived_at' => null]);
        $this->assertDatabaseHas('tasks', ['id' => $removed->id, 'archived_at' => null]);
        $this->assertDatabaseCount('task_activities', 0);
    }

    public function test_revision_detects_an_independently_edited_field_before_overwriting_it(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $user->id]);
        $task = Task::factory()->create(['user_id' => $user->id, 'directive_id' => $directive->id, 'title' => 'Judul awal', 'stage' => 'Tahap 1']);
        $location = "/directives/{$directive->id}";
        $this->actingAs($user)->post($location.'/revision')->assertRedirect($location.'/review');
        $draft = $this->editableDirective();
        $draft['tasks'] = [['task_id' => $task->id, 'title' => 'Judul usulan'] + $draft['tasks'][0]];
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $task->update(['title' => 'Judul dari edit tugas']);

        $this->get($location.'/review')->assertOk()->assertSee('Judul dari edit tugas')->assertSee('Perlu diselaraskan');
        $this->postJson($location.'/publish', ['version' => 2])->assertConflict();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Judul dari edit tugas']);
        $draft['version'] = 2;
        $draft['tasks'][0]['title'] = 'Judul dari edit tugas';
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $this->post($location.'/publish', ['version' => 3])->assertRedirect($location);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Judul dari edit tugas', 'assignee' => 'Maya']);
    }

    public function test_owner_can_cancel_only_the_current_revision_and_keep_the_published_checklist(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $other = User::factory()->create()->assignRole('user');
        $directive = Directive::factory()->create(['user_id' => $owner->id, 'title' => 'Arahan terbit']);
        $done = Task::factory()->create([
            'user_id' => $owner->id, 'directive_id' => $directive->id, 'title' => 'Tugas selesai', 'stage' => 'Tahap 1', 'status' => 'done',
        ]);
        $archived = Task::factory()->create([
            'user_id' => $owner->id, 'directive_id' => $directive->id, 'title' => 'Tugas lama', 'stage' => 'Tahap 1',
        ]);
        $location = "/directives/{$directive->id}";

        $this->actingAs($owner)->delete(route('tasks.destroy', $archived))->assertRedirect();
        $this->post($location.'/revision')->assertRedirect($location.'/review');
        $draft = ['title' => 'Revisi yang akan dibuang'] + $this->editableDirective();
        $draft['tasks'] = [['task_id' => $done->id, 'selected' => false] + $draft['tasks'][0]];
        $draft['new_task'] = ['title' => 'Usulan yang akan dibuang', 'stage' => 'Verifikasi'];
        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');

        $this->actingAs($other)->deleteJson($location.'/revision', ['version' => 2])->assertNotFound();
        $this->actingAs($owner)->deleteJson($location.'/revision', ['version' => 1])->assertConflict();
        $this->get($location.'/review?edit=1')->assertOk()->assertSee('Batalkan revisi');
        $this->delete($location.'/revision', ['version' => 2])->assertRedirect($location);
        $this->postJson($location.'/publish', ['version' => 2])->assertConflict();

        $this->assertDatabaseHas('directives', ['id' => $directive->id, 'title' => 'Arahan terbit', 'draft_payload' => null]);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('tasks', ['id' => $done->id, 'status' => 'done', 'archived_at' => null]);
        $this->assertNotNull($archived->refresh()->archived_at);
        $this->assertDatabaseCount('task_activities', 1);
        $this->get($location)->assertOk()->assertSee('Tugas selesai')->assertSee('Mulai revisi');
    }

    public function test_cancel_revision_cannot_discard_an_initial_draft(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->actingAs($user)->post('/directives/import', ['payload' => json_encode($this->directive(), JSON_THROW_ON_ERROR)])->assertRedirect();
        $directive = $user->directives()->firstOrFail();
        $location = "/directives/{$directive->id}/review";

        $this->deleteJson("/directives/{$directive->id}/revision", ['version' => 1])->assertConflict();

        $this->get($location)->assertOk()->assertSee('Rekonsiliasi dana B2B')->assertDontSee('Batalkan revisi');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_review_classifies_tasks_before_publish_and_keeps_the_classification_through_revision(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->actingAs($user)->post('/directives/import', ['payload' => json_encode($this->directive(), JSON_THROW_ON_ERROR)])->assertRedirect();
        $directive = $user->directives()->firstOrFail();
        $location = "/directives/{$directive->id}";
        $draft = $this->editableDirective();
        $draft['tasks'][0]['work_type'] = 'monitor';
        $draft['tasks'][1]['work_type'] = 'decision';
        $draft['new_task'] = ['title' => '', 'work_type' => ''];

        $this->patch($location.'/review', $draft)->assertRedirect($location.'/review');
        $this->get($location.'/review')->assertOk()->assertSee('Saya pantau')->assertSee('Perlu keputusan');
        $this->post($location.'/publish', ['version' => 2])->assertRedirect($location);
        $task = $directive->tasks()->where('title', $draft['tasks'][0]['title'])->firstOrFail();
        $this->assertSame('monitor', $task->work_type);
        $this->assertSame('Maya', $task->assignee);
        $this->assertNull($task->assigned_user_id);
        $decision = $directive->tasks()->where('title', $draft['tasks'][1]['title'])->firstOrFail();
        $this->assertSame('decision', $decision->work_type);

        $this->post($location.'/revision')->assertRedirect($location.'/review');
        $revision = $directive->refresh()->draft_payload;
        $revision['version'] = $directive->draft_version;
        unset($revision['tasks'][0]['work_type']);
        $revision['tasks'][1]['work_type'] = 'execute';
        $this->patch($location.'/review', $revision)->assertRedirect($location.'/review');
        $this->post($location.'/publish', ['version' => $revision['version'] + 1])->assertRedirect($location);
        $this->assertSame('monitor', $task->refresh()->work_type);
        $this->assertSame('execute', $decision->refresh()->work_type);
        $this->assertSame(2, $directive->tasks()->count());
    }

    private function editableDirective(): array
    {
        $draft = $this->directive();
        $draft['tasks'] = array_map(fn (array $task): array => $task + ['selected' => true], $draft['tasks']);

        return $draft + ['version' => 1];
    }

    private function directive(): array
    {
        return [
            'title' => 'Rekonsiliasi dana B2B',
            'summary' => 'Data awal belum lengkap',
            'project' => 'SSBO B2B',
            'questions' => ['Periode awal perlu dipastikan'],
            'tasks' => [
                ['title' => 'Cocokkan mutasi', 'stage' => 'Tahap 1', 'assignee' => 'Maya', 'due_date' => '2026-12-02'],
                ['title' => 'Susun laporan Seller', 'stage' => 'Dua laporan'],
            ],
        ];
    }
}
