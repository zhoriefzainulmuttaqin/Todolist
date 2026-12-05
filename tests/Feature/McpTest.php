<?php

namespace Tests\Feature;

use App\Mcp\Servers\TodoServer;
use App\Mcp\Tools\CreateTasksTool;
use App\Mcp\Tools\DeleteTaskTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\UpdateTaskTool;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create()->assignRole('user');
    }

    public function test_agent_creates_tasks_for_token_owner(): void
    {
        TodoServer::actingAs($this->user)->tool(CreateTasksTool::class, [
            'tasks' => [
                ['title' => 'Packing barang', 'priority' => 'high', 'due_date' => '2026-12-20'],
                ['title' => 'Cari truk pindahan', 'category' => 'Pindahan'],
            ],
        ])->assertOk();

        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseCount('task_activities', 2);
        $this->assertDatabaseHas('task_activities', ['actor_id' => $this->user->id, 'action' => 'created', 'channel' => 'mcp']);
        $this->assertDatabaseHas('tasks', ['title' => 'Packing barang', 'source' => 'ai', 'user_id' => $this->user->id]);
    }

    public function test_agent_only_sees_and_edits_own_tasks(): void
    {
        $other = User::factory()->create()->assignRole('user');
        $mine = Task::create(['title' => 'Mine', 'user_id' => $this->user->id]);
        $theirs = Task::create(['title' => 'Theirs', 'user_id' => $other->id]);

        TodoServer::actingAs($this->user)->tool(ListTasksTool::class)->assertOk()->assertSee('Mine')->assertDontSee('Theirs');

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $mine->id, 'is_completed' => true])->assertOk();
        $this->assertTrue($mine->fresh()->is_completed);

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $theirs->id, 'is_completed' => true])->assertHasErrors();
        $this->assertFalse($theirs->fresh()->is_completed);
    }

    public function test_legacy_pic_cannot_use_mcp_to_read_or_change_another_users_task(): void
    {
        $pic = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($this->user)->for($pic, 'assignedUser')->create([
            'title' => 'Rencana pribadi pemilik',
            'status' => 'waiting',
        ]);

        TodoServer::actingAs($pic)->tool(ListTasksTool::class, ['status' => 'waiting'])
            ->assertOk()->assertDontSee($task->title);
        TodoServer::actingAs($pic)->tool(UpdateTaskTool::class, ['id' => $task->id, 'status' => 'done'])->assertHasErrors();
        TodoServer::actingAs($pic)->tool(DeleteTaskTool::class, ['id' => $task->id])->assertHasErrors();
        $this->assertSame('waiting', $task->fresh()->status);
        $this->assertDatabaseCount('task_activities', 0);

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'status' => 'in_progress'])
            ->assertOk()->assertSee('"status": "in_progress"');
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'is_completed' => false])
            ->assertOk()->assertSee('"status": "in_progress"');
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id, 'actor_id' => $this->user->id, 'channel' => 'mcp', 'action' => 'status_changed',
        ]);
    }

    public function test_agent_delete_archives_and_hides_the_task_from_listing_and_updates(): void
    {
        $task = Task::factory()->for($this->user)->create([
            'title' => 'Tugas lama selesai',
            'is_completed' => true,
        ]);

        TodoServer::actingAs($this->user)->tool(DeleteTaskTool::class, ['id' => $task->id])
            ->assertOk()->assertSee('archived');
        TodoServer::actingAs($this->user)->tool(ListTasksTool::class, ['status' => 'completed'])
            ->assertOk()->assertDontSee('Tugas lama selesai');
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'is_completed' => false])
            ->assertHasErrors();
        TodoServer::actingAs($this->user)->tool(DeleteTaskTool::class, ['id' => $task->id])
            ->assertOk();

        $this->assertNotNull($task->fresh()->archived_at);
        $this->assertTrue($task->fresh()->is_completed);
        $this->assertDatabaseCount('task_activities', 1);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'actor_id' => $this->user->id,
            'channel' => 'mcp',
            'action' => 'archived',
        ]);
    }

    public function test_agent_rejects_an_unknown_workflow_status(): void
    {
        $task = Task::factory()->for($this->user)->create(['title' => 'Uji status']);

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'status' => 'blocked'])
            ->assertHasErrors();

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertDatabaseCount('task_activities', 0);
    }

    public function test_agent_uses_a_pic_label_and_can_filter_its_own_projects(): void
    {
        $project = Project::factory()->for($this->user)->create();
        $otherProject = Project::factory()->create();

        TodoServer::actingAs($this->user)->tool(CreateTasksTool::class, ['tasks' => [
            ['title' => 'Persiapan rilis', 'assignee' => 'Rani', 'status' => 'waiting', 'project_id' => $project->id],
            ['title' => 'Tugas umum'],
        ]])->assertOk()->assertSee('"status": "waiting"');

        $task = $this->user->tasks()->where('title', 'Persiapan rilis')->sole();
        $this->assertSame('Rani', $task->picName());
        $this->assertNull($task->assigned_user_id);
        $this->assertSame($project->id, $task->project_id);

        TodoServer::actingAs($this->user)->tool(ListTasksTool::class, ['project_id' => $project->id])
            ->assertOk()->assertSee('Persiapan rilis')->assertDontSee('Tugas umum');
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'project_id' => $otherProject->id])
            ->assertHasErrors();
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assigned_user_id' => $this->user->id])
            ->assertHasErrors();
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assignee' => null])
            ->assertOk();
        $this->assertNull($task->fresh()->picName());
        $this->assertSame($project->id, $task->fresh()->project_id);
    }

    public function test_stdio_needs_an_explicit_personal_token(): void
    {
        $admin = User::factory()->create()->assignRole('superadmin');
        Task::factory()->for($admin)->create(['title' => 'Catatan admin']);
        Task::factory()->for($this->user)->create(['title' => 'Tugas akun yang terhubung']);

        config(['services.mcp.token' => null]);
        TodoServer::tool(ListTasksTool::class)->assertHasErrors();

        config(['services.mcp.token' => $this->user->issueApiToken()]);
        TodoServer::tool(ListTasksTool::class)->assertOk()
            ->assertSee('Tugas akun yang terhubung')->assertDontSee('Catatan admin');
    }

    public function test_agent_respects_role_permissions(): void
    {
        $this->user->syncRoles([]);

        TodoServer::actingAs($this->user)->tool(CreateTasksTool::class, ['tasks' => [['title' => 'x']]])->assertHasErrors();
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_http_endpoint_requires_valid_token_and_permission(): void
    {
        $this->postJson('/mcp/todo', [])->assertUnauthorized();
        $this->withToken('todo_wrong')->postJson('/mcp/todo', [])->assertUnauthorized();

        $plain = $this->user->issueApiToken();
        $this->user->syncRoles([]);
        $this->withToken($plain)->postJson('/mcp/todo', [])->assertForbidden();
    }

    public function test_signature_and_connect_pages(): void
    {
        $this->actingAs($this->user)->getJson('/tasks/signature')->assertOk()->assertJsonStructure(['sig', 'ai']);
        $this->actingAs($this->user)->get('/connect')->assertOk();
    }

    public function test_connect_page_shows_the_codex_command_for_the_configured_mcp_url(): void
    {
        config(['app.url' => 'https://todo.example.test']);

        $this->actingAs($this->user)->get('/connect')
            ->assertOk()
            ->assertSee('codex mcp add todo_ai --url \'https://todo.example.test/mcp/todo\' --bearer-token-env-var TODO_AI_MCP_TOKEN')
            ->assertSee('codex mcp get todo_ai');
    }
}
