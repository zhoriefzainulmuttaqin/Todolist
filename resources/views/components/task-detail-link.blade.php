@props(['task', 'context' => []])

<a href="{{ route('tasks.show', ['task' => $task] + $context) }}" data-task-detail aria-haspopup="dialog"
    {{ $attributes->class(['task-detail-link', 'task-title-done' => $task->is_completed]) }}>{{ $task->title }}</a>
