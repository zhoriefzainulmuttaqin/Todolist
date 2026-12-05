<?php

namespace App\Support;

use App\Models\Directive;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DirectiveTaskWriter
{
    public function __construct(private TaskLifecycle $lifecycle) {}

    /** @return array<int, array<string, string|null>> */
    public function snapshot(Directive $directive): array
    {
        return $this->activeTasks($directive)->lockForUpdate()->get()
            ->mapWithKeys(fn (Task $task): array => [$task->id => $this->fields($task)])->all();
    }

    /** @return list<array{kind: string, item: array<string, mixed>, task: ?Task, values: array<string, mixed>, before: array<string, string|null>, conflicts: list<string>}> */
    public function plan(Directive $directive, bool $lock = false): array
    {
        $draft = $directive->draft_payload;
        $query = $this->activeTasks($directive)->with('assignedUser:id,name');
        $current = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');

        $operations = [];
        foreach ($draft['tasks'] as $item) {
            $taskId = $item['task_id'];
            $task = $current->get($taskId);
            $live = $task ? $this->fields($task) : [];
            $values = [];
            $conflicts = [];

            if (! $item['selected']) {
                $kind = $task ? 'archive' : 'omit';
            } elseif ($taskId === null) {
                $kind = 'add';
                $values = Arr::only($item, DirectivePayload::REVIEW_TASK_FIELDS) + [
                    'directive_id' => $directive->id,
                    'project_id' => $directive->project_id,
                    'category' => $draft['project'],
                    'source' => 'ai',
                ];
            } elseif ($task === null) {
                $kind = 'conflict';
            } else {
                $original = $draft['base_tasks'][$taskId] + ['work_type' => Task::WORK_TYPE_EXECUTE];
                $desired = Arr::only($item, DirectivePayload::REVIEW_TASK_FIELDS);
                if ($draft['project'] !== $directive->project && $original['category'] === $directive->project) {
                    $desired['category'] = $draft['project'];
                }

                foreach ($desired as $field => $value) {
                    if ($value === $original[$field] || $value === $live[$field]) {
                        continue;
                    }

                    $values[$field] = $value;
                    if ($live[$field] !== $original[$field]) {
                        $conflicts[] = $field;
                    }
                }

                $kind = match (true) {
                    $conflicts !== [] => 'conflict',
                    $values !== [] => 'update',
                    default => 'retain',
                };
            }

            $operations[] = [
                'kind' => $kind,
                'item' => $task && $kind !== 'conflict' ? [...$item, ...$live, ...$values] : $item,
                'task' => $task,
                'values' => $values,
                'before' => array_intersect_key($live, $values),
                'conflicts' => $conflicts,
            ];
        }

        return $operations;
    }

    public function publish(User $user, Directive $directive, string $channel): void
    {
        $operations = $this->plan($directive, lock: true);
        if (in_array('conflict', array_column($operations, 'kind'), true)) {
            throw new ConflictHttpException('Ada tugas yang berubah sejak revisi dibuka. Tinjau dan selaraskan perubahan sebelum menerbitkan.');
        }

        foreach ($operations as $operation) {
            match ($operation['kind']) {
                'add' => $this->lifecycle->create($user, $operation['values'], $channel),
                'update' => $this->lifecycle->update($user, $operation['task'], $operation['values'], $channel),
                'archive' => $this->lifecycle->archive($user, $operation['task'], $channel),
                default => null,
            };
        }
    }

    /** @return HasMany<Task, Directive> */
    private function activeTasks(Directive $directive): HasMany
    {
        return $directive->tasks()->active()->where('user_id', $directive->user_id)->orderBy('id');
    }

    /** @return array{title: string, stage: ?string, assignee: ?string, due_date: ?string, priority: string, description: ?string, category: ?string, work_type: string} */
    private function fields(Task $task): array
    {
        return [
            'title' => $task->title,
            'stage' => $task->stage,
            'assignee' => $task->assignee,
            'due_date' => $task->due_date?->toDateString(),
            'priority' => $task->priority,
            'description' => $task->description,
            'category' => $task->category,
            'work_type' => $task->work_type,
        ];
    }
}
