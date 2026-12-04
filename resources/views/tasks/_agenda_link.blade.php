@php($taskUrl = route(auth()->user()->can('update', $task) ? 'tasks.edit' : 'tasks.history', ['task' => $task, ...$displayQuery, ...$filterQuery, 'from' => 'tasks']))
<a href="{{ $taskUrl }}" class="agenda-task-link {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</a>
