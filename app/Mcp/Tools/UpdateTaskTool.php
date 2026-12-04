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

#[Name('update_task')]
#[Description('Update a task by id: change fields or mark it completed / not completed.')]
class UpdateTaskTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.update');
        if ($denied) {
            return $denied;
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'category' => ['sometimes', 'nullable', 'string', 'max:50'],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'is_completed' => ['sometimes', 'boolean'],
        ]);

        $task = Task::visibleTo($user)->find($data['id']);

        if (! $task) {
            return Response::error("Task {$data['id']} not found.");
        }

        unset($data['id']);
        $task->update($data);

        return Response::text(json_encode($task->fresh()->toMcpArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Task id.')->required(),
            'title' => $schema->string(),
            'description' => $schema->string(),
            'priority' => $schema->string()->enum(Task::PRIORITIES),
            'category' => $schema->string(),
            'due_date' => $schema->string()->description('YYYY-MM-DD'),
            'is_completed' => $schema->boolean(),
        ];
    }
}
