<?php

namespace Tests\Feature;

use App\Mcp\Servers\TodoServer;
use App\Mcp\Tools\CreateTasksTool;
use App\Mcp\Tools\DeleteTaskTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\UpdateTaskTool;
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

    public function test_agent_can_update_only_the_status_of_an_assigned_task(): void
    {
        $pic = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($this->user)->for($pic, 'assignedUser')->create([
            'title' => 'Rencana yang didelegasikan',
            'status' => 'waiting',
        ]);
        Task::factory()->for($pic)->create(['title' => 'Rencana pribadi', 'status' => 'todo']);

        TodoServer::actingAs($pic)->tool(ListTasksTool::class, ['status' => 'waiting'])
            ->assertOk()->assertSee('Rencana yang didelegasikan')->assertDontSee('Rencana pribadi');

        TodoServer::actingAs($pic)->tool(UpdateTaskTool::class, ['id' => $task->id, 'title' => 'Judul lain', 'status' => 'done'])
            ->assertHasErrors();
        TodoServer::actingAs($pic)->tool(DeleteTaskTool::class, ['id' => $task->id])->assertHasErrors();

        TodoServer::actingAs($pic)->tool(UpdateTaskTool::class, ['id' => $task->id, 'status' => 'in_progress'])
            ->assertOk()->assertSee('"status": "in_progress"');
        TodoServer::actingAs($pic)->tool(UpdateTaskTool::class, ['id' => $task->id, 'is_completed' => false])
            ->assertOk()->assertSee('"status": "in_progress"');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Rencana yang didelegasikan',
            'status' => 'in_progress',
            'is_completed' => false,
            'archived_at' => null,
        ]);
        $this->assertDatabaseCount('task_activities', 1);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'actor_id' => $pic->id,
            'channel' => 'mcp',
            'action' => 'status_changed',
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

    public function test_agent_only_assigns_known_active_users_and_can_remove_the_assignment(): void
    {
        $pic = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);

        TodoServer::actingAs($this->user)->tool(CreateTasksTool::class, ['tasks' => [
            ['title' => 'Tugas baru', 'assigned_user_id' => $pic->id, 'status' => 'waiting'],
        ]])->assertOk()->assertSee('"status": "waiting"');

        $task = $this->user->tasks()->sole();
        $this->assertSame($pic->id, $task->assigned_user_id);
        $this->assertSame('waiting', $task->status);

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assigned_user_id' => $inactive->id])
            ->assertHasErrors();
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assigned_user_id' => true])
            ->assertHasErrors(['The assigned user id field must be an integer.']);
        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assigned_user_id' => ''])
            ->assertHasErrors(['Provide an integer user ID or null for the assignment.']);
        $this->assertSame($pic->id, $task->fresh()->assigned_user_id);

        TodoServer::actingAs($this->user)->tool(UpdateTaskTool::class, ['id' => $task->id, 'assigned_user_id' => null])
            ->assertOk();
        $this->assertNull($task->fresh()->assigned_user_id);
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
