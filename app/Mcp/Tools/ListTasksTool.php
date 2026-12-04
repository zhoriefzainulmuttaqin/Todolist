<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_tasks')]
#[Description('List tasks in the todo list. Optionally filter by status (all, active, completed). Use this before creating tasks to avoid duplicates.')]
class ListTasksTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.view');
        if ($denied) {
            return $denied;
        }

        $status = $request->get('status', 'all');

        $tasks = Task::visibleTo($user)
            ->when($status === 'active', fn ($q) => $q->where('is_completed', false))
            ->when($status === 'completed', fn ($q) => $q->where('is_completed', true))
            ->orderBy('is_completed')->orderBy('id')
            ->get()
            ->map->toMcpArray();

        return Response::text(json_encode($tasks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(['all', 'active', 'completed'])->description('Filter by status. Default: all.'),
        ];
    }
}
