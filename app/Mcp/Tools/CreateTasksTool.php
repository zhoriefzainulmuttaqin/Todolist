<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Models\Task;
use App\Support\TaskLifecycle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create_tasks')]
#[Description('Create standalone tasks specified by the user. Use save_directive for a checklist extracted from a conversation or meeting notes.')]
class CreateTasksTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request, TaskLifecycle $lifecycle): Response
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
            'tasks.*.status' => ['sometimes', Rule::in(Task::STATUSES)],
            'tasks.*.assignee' => ['nullable', 'string', 'max:120'],
            'tasks.*.project_id' => ['nullable', 'integer:strict', 'min:1', Rule::exists('projects', 'id')->where('user_id', $user->id)],
            'tasks.*.assigned_user_id' => ['prohibited'],
        ], [
            'tasks.*.assigned_user_id.prohibited' => 'Use assignee for the PIC text label.',
        ]);

        $created = DB::transaction(
            fn (): Collection => collect($data['tasks'])->map(fn (array $task): array => $lifecycle->create($user, [
                ...$task,
                'priority' => $task['priority'] ?? 'medium',
                'source' => 'ai',
            ], 'mcp')->toMcpArray()),
            attempts: 3,
        );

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
                    'status' => $schema->string()->enum(Task::STATUSES)->description('Workflow status. Defaults to todo.'),
                    'assignee' => $schema->string()->nullable()->description('Optional PIC names separated by commas.'),
                    'project_id' => $schema->integer()->nullable()->description('ID of an owned project.'),
                ]))
                ->description('Tasks to create (max 50).')
                ->required(),
        ];
    }
}
