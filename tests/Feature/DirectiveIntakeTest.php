<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectiveIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_http_mcp_saves_one_grouped_checklist_and_api_retry_reuses_it(): void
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
        ])->assertOk()->assertJsonPath('result.structuredContent.created_count', 2);

        $id = $result->json('result.structuredContent.id');

        $this->withToken($token)->postJson('/api/ai/directives', $this->directive())
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('created_count', 0);

        $this->assertDatabaseCount('directives', 1);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('tasks', [
            'directive_id' => $id, 'user_id' => $user->id, 'assignee' => 'Maya', 'stage' => 'Tahap 1',
        ]);

        $this->actingAs($user)->get("/directives/{$id}")
            ->assertOk()->assertSeeInOrder(['Rangkuman', 'Data awal belum lengkap', 'Tahap 1', 'Maya', '02 Des 2026', 'Dua laporan', 'Perlu dikonfirmasi']);

        $other = User::factory()->create()->assignRole('user');
        $this->actingAs($other)->get("/directives/{$id}")->assertNotFound();
    }

    public function test_api_rejects_missing_authorization_and_invalid_batches_without_partial_writes(): void
    {
        $this->postJson('/api/ai/directives', $this->directive())->assertUnauthorized();

        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();
        $invalid = $this->directive();
        $invalid['tasks'][1]['due_date'] = '2026-02-30';

        $this->withToken($token)->postJson('/api/ai/directives', $invalid)
            ->assertUnprocessable()->assertJsonValidationErrors('tasks.1.due_date');

        $user->syncRoles([]);
        $user->givePermissionTo('mcp.use');
        $this->withToken($token)->postJson('/api/ai/directives', $this->directive())->assertForbidden();
        $this->assertDatabaseCount('directives', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_gpt_action_schema_and_create_response_match(): void
    {
        $this->getJson('/integrations/openapi.json')
            ->assertOk()
            ->assertJsonFragment(['operationId' => 'saveDirective'])
            ->assertJsonFragment(['scheme' => 'bearer'])
            ->assertJsonFragment(['required' => ['title', 'stage']]);

        $user = User::factory()->create()->assignRole('user');
        $token = $user->issueApiToken();

        $result = $this->withToken($token)->postJson('/api/ai/directives', $this->directive())
            ->assertCreated()->assertJsonPath('created_count', 2);

        $this->assertSame(route('directives.show', $result->json('id')), $result->json('url'));
        $user->issueApiToken();
        $this->postJson('/api/ai/directives', $this->directive())->assertUnauthorized();
    }

    public function test_paste_import_accepts_fenced_json_and_tasks_are_checkable(): void
    {
        $user = User::factory()->create()->assignRole('user');
        $this->actingAs($user)->from('/directives/import')
            ->post('/directives/import', ['payload' => 'bukan JSON'])->assertSessionHasErrors('payload');

        $json = json_encode($this->directive(), JSON_THROW_ON_ERROR);
        $result = $this->post('/directives/import', ['payload' => "\x60\x60\x60json\n{$json}\n\x60\x60\x60"])->assertRedirect();
        $location = $result->headers->get('Location');
        $task = $user->tasks()->firstOrFail();

        $this->from($location)->patch(route('tasks.toggle', $task))->assertRedirect($location);
        $this->get($location)->assertSee('1 dari 2 selesai');
        $this->get('/directives')->assertSee('Rekonsiliasi dana B2B');
        $this->get('/directives/import')->assertSee('Salin prompt');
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
