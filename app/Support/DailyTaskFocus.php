<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DailyTaskFocus
{
    /** @return list<int> */
    public function visibleIds(User $user, string $day): array
    {
        return $this->forDay($user, $day)
            ->whereIn('task_id', Task::visibleTo($user)->active()->select('id'))
            ->orderBy('id')->pluck('task_id')->map(fn ($id): int => (int) $id)->all();
    }

    public function set(User $user, Task $task, string $day, bool $focused): void
    {
        DB::transaction(function () use ($user, $task, $day, $focused): void {
            // A no-op write locks the owner even on SQLite, where SELECT FOR UPDATE is ignored.
            DB::table('users')->where('id', $user->id)->update(['id' => DB::raw('id')]);
            $target = Task::active()->lockForUpdate()->findOrFail($task->id);
            Gate::forUser($user)->authorize('view', $target);

            $daily = $this->forDay($user, $day);
            $entry = (clone $daily)->where('task_id', $target->id);
            if (! $focused) {
                $entry->delete();

                return;
            }

            if ($entry->exists()) {
                return;
            }

            (clone $daily)->whereNotIn('task_id', Task::visibleTo($user)->active()->select('id'))->delete();
            if ($daily->count() >= 3) {
                throw ValidationException::withMessages(['focused' => 'Maksimal tiga tugas fokus per hari. Lepaskan satu fokus terlebih dahulu.']);
            }

            DB::table('daily_task_focuses')->insert(['user_id' => $user->id, 'focus_date' => $day, 'task_id' => $target->id]);
        }, attempts: 3);
    }

    private function forDay(User $user, string $day): Builder
    {
        return DB::table('daily_task_focuses')->where('user_id', $user->id)->where('focus_date', $day);
    }
}
