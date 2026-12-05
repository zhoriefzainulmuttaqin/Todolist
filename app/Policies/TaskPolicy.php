<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->can('tasks.view') && $this->owns($user, $task);
    }

    public function update(User $user, Task $task): bool
    {
        return $task->archived_at === null && $user->can('tasks.update') && $this->owns($user, $task);
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can('tasks.delete') && $this->owns($user, $task);
    }

    public function restore(User $user, Task $task): bool
    {
        return $this->delete($user, $task);
    }

    private function owns(User $user, Task $task): bool
    {
        return $task->user_id === $user->id;
    }
}
