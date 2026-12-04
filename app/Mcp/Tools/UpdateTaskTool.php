<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('update_task')]
#[Description('Update a task by id. The task owner or a manager can edit fields. The assigned user can change the workflow status.')]
class UpdateTaskTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request, TaskLifecycle $lifecycle): Response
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
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'is_completed' => ['sometimes', 'boolean'],
            'assigned_user_id' => ['sometimes', 'nullable', 'required_unless:assigned_user_id,null', 'integer:strict', Rule::exists(User::class, 'id')->where('is_active', true)],
        ], [
            'assigned_user_id.required_unless' => 'Provide an integer user ID or null for the assignment.',
        ]);

        $id = $data['id'];
        $task = Task::active()->visibleTo($user)->find($id);

        if (! $task) {
            return Response::error("Task {$id} not found.");
        }

        unset($data['id']);

        try {
            $updated = $lifecycle->update($user, $task, $data, 'mcp');
        } catch (AuthorizationException) {
            return Response::error('Forbidden: you cannot edit these task fields.');
        } catch (ModelNotFoundException) {
            return Response::error("Task {$id} not found.");
        }

        return Response::text(json_encode($updated->toMcpArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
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
            'status' => $schema->string()->enum(Task::STATUSES)->description('Workflow status. Takes precedence over is_completed if both are supplied.'),
            'is_completed' => $schema->boolean()->description('Set true to mark done or false to reopen a completed task.'),
            'assigned_user_id' => $schema->integer()->nullable()->description('Known user ID for the person responsible. Send null to remove the assignment.'),
        ];
    }
}
