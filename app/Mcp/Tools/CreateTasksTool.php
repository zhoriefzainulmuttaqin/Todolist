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

#[Name('create_tasks')]
#[Description('Create one or more tasks at once. Break goals or free text (notes, meeting minutes) into concrete, actionable tasks with priority, category and due date.')]
class CreateTasksTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request): Response
    {
        [$user, $denied] = $this->authorizeMcp('tasks.create');
        if ($denied) {
            return $denied;
        }

        $data = $request->validate([
            'tasks' => ['required', 'array', 'min:1', 'max:50'],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.description' => ['nullable', 'string', 'max:2000'],
            'tasks.*.priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'tasks.*.category' => ['nullable', 'string', 'max:50'],
            'tasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $created = collect($data['tasks'])->map(fn (array $t) => Task::create([
            ...$t,
            'user_id' => $user->id,
            'priority' => $t['priority'] ?? 'medium',
            'source' => 'ai',
        ])->toMcpArray());

        return Response::text(json_encode(
            ['created' => $created->count(), 'tasks' => $created],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT,
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tasks' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->description('Short actionable title.')->required(),
                    'description' => $schema->string()->description('Optional details.'),
                    'priority' => $schema->string()->enum(Task::PRIORITIES)->description('Default: medium.'),
                    'category' => $schema->string()->description('Short label, e.g. Work, Home, Study.'),
                    'due_date' => $schema->string()->description('Due date in YYYY-MM-DD.'),
                ]))
                ->description('Tasks to create (max 50).')
                ->required(),
        ];
    }
}
