<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tasks')]
#[Description('List tasks outside the archive. Filter by workflow status or by active (unfinished) and completed. Use this before creating tasks to avoid duplicates.')]
#[IsReadOnly]
class ListTasksTool extends Tool
{
    use ResolvesMcpUser;

    private const FILTERS = ['all', 'active', 'completed', ...Task::STATUSES];

    public function handle(Request $request): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.view');
        if ($denied) {
            return $denied;
        }

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(self::FILTERS)],
            'project_id' => ['sometimes', 'integer:strict', Rule::exists('projects', 'id')->where('user_id', $user->id)],
        ]);
        $status = $data['status'] ?? 'all';
        $query = Task::active()->visibleTo($user)
            ->when(isset($data['project_id']), fn ($query) => $query->where('project_id', $data['project_id']));

        match ($status) {
            'active' => $query->where('is_completed', false),
            'completed' => $query->where('is_completed', true),
            'all' => null,
            default => $query->where('status', $status),
        };

        $tasks = $query->orderBy('is_completed')->orderBy('id')->get()->map->toMcpArray();

        return Response::text(json_encode($tasks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(self::FILTERS)->description('Filter by status. Default: all.'),
            'project_id' => $schema->integer()->description('Filter by an owned project ID.'),
        ];
    }
}
