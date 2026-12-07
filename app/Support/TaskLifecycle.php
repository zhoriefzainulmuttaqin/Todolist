<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TaskLifecycle
{
    private const EDITABLE_FIELDS = [
        'title', 'description', 'priority', 'category', 'due_date', 'stage',
        'assignee', 'status', 'project_id', 'is_completed',
        'work_type', 'follow_up_date', 'follow_up_note', 'evidence_url',
    ];

    public function create(User $actor, array $attributes, string $channel = 'web'): Task
    {
        return DB::transaction(function () use ($actor, $attributes, $channel): Task {
            $task = new Task;
            $task->user()->associate($actor);
            $this->fill($task, Arr::only($attributes, [...self::EDITABLE_FIELDS, 'directive_id', 'source']));

            if (! $task->save()) {
                throw new RuntimeException('Task could not be created.');
            }

            $this->recordActivity($task, $actor, $channel, 'created', []);

            return $task;
        }, attempts: 3);
    }

    public function update(User $actor, Task $task, array $attributes, string $channel = 'web'): Task
    {
        $attributes = Arr::only($attributes, self::EDITABLE_FIELDS);
        $statusOnly = $attributes !== [] && Arr::except($attributes, ['status', 'is_completed']) === [];

        return $this->mutate(
            $actor,
            $task,
            $channel,
            $statusOnly ? 'updateStatus' : 'update',
            $statusOnly ? 'status_changed' : 'updated',
            fn (Task $locked) => $this->fill($locked, $attributes),
        );
    }

    public function changeStatus(User $actor, Task $task, string $status, string $channel = 'web'): Task
    {
        return $this->update($actor, $task, ['status' => $status], $channel);
    }

    public function toggle(User $actor, Task $task, string $channel = 'web'): Task
    {
        return $this->mutate($actor, $task, $channel, 'updateStatus', 'status_changed', function (Task $locked): void {
            $locked->status = $locked->is_completed ? Task::STATUS_TODO : Task::STATUS_DONE;
        });
    }

    public function undoCompletion(User $actor, Task $task, int $activityId): Task
    {
        return $this->mutate($actor, $task, 'web', 'updateStatus', 'completion_undone', function (Task $locked) use ($actor, $activityId): void {
            $latest = $locked->activities()->whereNotNull('changes->status->after')->latest('id')->first();
            if (! $locked->is_completed || $latest?->id !== $activityId || $latest->actor_id !== $actor->id
                || $latest->action !== 'status_changed' || $latest->changes['status']['after'] !== Task::STATUS_DONE) {
                throw ValidationException::withMessages(['status' => 'Status tugas sudah berubah. Periksa status terbarunya.']);
            }

            $locked->status = $latest->changes['status']['before'];
        }, $activityId);
    }

    public function attachEvidence(User $actor, Task $task, string $url): Task
    {
        return $this->mutate($actor, $task, 'web', 'update', 'updated', function (Task $locked) use ($url): void {
            if ($locked->evidence_url !== null && $locked->evidence_url !== $url) {
                throw ValidationException::withMessages(['evidence_url' => 'Bukti sudah ditambahkan. Buka detail tugas untuk mengubahnya.']);
            }

            $locked->evidence_url = $url;
        });
    }

    public function archive(User $actor, Task $task, string $channel = 'web'): Task
    {
        return $this->mutate($actor, $task, $channel, 'delete', 'archived', function (Task $locked): void {
            $locked->archived_at ??= now();
        });
    }

    public function restore(User $actor, Task $task, string $channel = 'web'): Task
    {
        return $this->mutate($actor, $task, $channel, 'restore', 'restored', function (Task $locked): void {
            $locked->archived_at = null;
        });
    }

    /** @param Closure(Task): void $apply */
    private function mutate(User $actor, Task $task, string $channel, string $ability, string $action, Closure $apply, ?int $undoneCompletionId = null): Task
    {
        return DB::transaction(function () use ($actor, $task, $channel, $ability, $action, $apply, $undoneCompletionId): Task {
            $locked = Task::query()
                ->when(in_array($ability, ['update', 'updateStatus'], true), fn ($query) => $query->active())
                ->lockForUpdate()
                ->findOrFail($task->getKey());
            Gate::forUser($actor)->authorize($ability, $locked);

            $before = $this->snapshot($locked);
            $apply($locked);

            if ($locked->isDirty()) {
                if (! $locked->save()) {
                    throw new RuntimeException('Task could not be saved.');
                }

                $this->recordActivity($locked, $actor, $channel, $action, $before, $undoneCompletionId);
            }

            return $locked;
        }, attempts: 3);
    }

    private function fill(Task $task, array $attributes): void
    {
        if (array_key_exists('status', $attributes)) {
            if (! in_array($attributes['status'], Task::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => 'Status tugas tidak valid.']);
            }

            unset($attributes['is_completed']);
        }

        if (isset($attributes['project_id']) && ! Project::query()
            ->where('user_id', $task->user_id)->whereKey($attributes['project_id'])->exists()) {
            throw ValidationException::withMessages(['project_id' => 'Pilih proyek milik Anda.']);
        }

        if (array_key_exists('assignee', $attributes)) {
            $names = TaskPicNames::split($attributes['assignee']);
            $attributes['assignee'] = $names === [] ? null : implode(',', $names);
            $task->assigned_user_id = null;
        }

        $task->fill($attributes);
    }

    /** @return array<string, int|string|null> */
    private function snapshot(Task $task): array
    {
        return [
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority,
            'category' => $task->category,
            'project_id' => $task->project_id,
            'due_date' => $task->due_date?->toDateString(),
            'work_type' => $task->work_type,
            'follow_up_date' => $task->follow_up_date?->toDateString(),
            'follow_up_note' => $task->follow_up_note,
            'evidence_url' => $task->evidence_url,
            'stage' => $task->stage,
            'assignee' => $task->assignee,
            'status' => $task->status,
            'assigned_user_id' => $task->assigned_user_id,
            'archived_at' => $task->archived_at?->toDateTimeString(),
        ];
    }

    /** @param array<string, int|string|null> $before */
    private function recordActivity(Task $task, User $actor, string $channel, string $action, array $before, ?int $undoneCompletionId = null): void
    {
        $changes = [];
        foreach ($this->snapshot($task) as $field => $value) {
            $previous = $before[$field] ?? null;
            if ($previous !== $value) {
                $changes[$field] = ['before' => $previous, 'after' => $value];
            }
        }

        if ($changes === []) {
            return;
        }

        if ($undoneCompletionId !== null) {
            $changes['status']['undone_completion_id'] = $undoneCompletionId;
        }

        if (isset($changes['assigned_user_id'])) {
            $assignment = $changes['assigned_user_id'];
            $names = User::whereKey(array_filter([$assignment['before'], $assignment['after']]))->pluck('name', 'id');
            $changes['assigned_user_id'] += [
                'before_label' => $names[$assignment['before']] ?? null,
                'after_label' => $names[$assignment['after']] ?? null,
            ];
        }

        if (isset($changes['project_id'])) {
            $project = $changes['project_id'];
            $names = Project::query()->where('user_id', $task->user_id)
                ->whereKey(array_filter([$project['before'], $project['after']]))->pluck('name', 'id');
            $changes['project_id'] += [
                'before_label' => $names[$project['before']] ?? null,
                'after_label' => $names[$project['after']] ?? null,
            ];
        }

        $activity = $task->activities()->make([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'channel' => $channel,
            'action' => $action,
            'changes' => $changes,
        ]);

        if (! $activity->save()) {
            throw new RuntimeException('Task activity could not be saved.');
        }
    }
}
