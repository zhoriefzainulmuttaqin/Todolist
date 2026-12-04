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

#[Name('delete_task')]
#[Description('Permanently delete a task by id.')]
class DeleteTaskTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.delete');
        if ($denied) {
            return $denied;
        }

        $data = $request->validate(['id' => ['required', 'integer']]);

        $deleted = Task::visibleTo($user)->whereKey($data['id'])->delete();

        return $deleted
            ? Response::text("Task {$data['id']} deleted.")
            : Response::error("Task {$data['id']} not found.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Task id.')->required(),
        ];
    }
}
