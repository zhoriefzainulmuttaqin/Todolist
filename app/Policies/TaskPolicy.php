<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function update(User $user, Task $task): bool
    {
        return $user->can('tasks.update') && $this->owns($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can('tasks.delete') && $this->owns($user, $task);
    }

    private function owns(User $user, Task $task): bool
    {
        return $task->user_id === $user->id || $user->can('tasks.view-all');
    }
}
