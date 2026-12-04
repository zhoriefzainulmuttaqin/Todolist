<?php

namespace Tests\Feature;

use App\Mcp\Servers\TodoServer;
use App\Mcp\Tools\CreateTasksTool;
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
}
