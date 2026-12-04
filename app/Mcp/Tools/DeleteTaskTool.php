<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Models\Task;
use App\Support\TaskLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('delete_task')]
#[Description('Archive a task by id. An archived task can be restored from the web app.')]
class DeleteTaskTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request, TaskLifecycle $lifecycle): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.delete');
        if ($denied) {
            return $denied;
        }

        $data = $request->validate(['id' => ['required', 'integer']]);
        $id = $data['id'];
        $task = Task::visibleTo($user)->find($id);

        if (! $task) {
            return Response::error("Task {$id} not found.");
        }

        try {
            $lifecycle->archive($user, $task, 'mcp');
        } catch (AuthorizationException) {
            return Response::error('Forbidden: you cannot archive this task.');
        } catch (ModelNotFoundException) {
            return Response::error("Task {$id} not found.");
        }

        return Response::text("Task {$id} archived.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Task id.')->required(),
        ];
    }
}
