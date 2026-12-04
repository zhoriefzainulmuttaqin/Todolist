<li class="task-row">
    @include('tasks._check')

    <div class="min-w-0 flex-1 py-2">
        <p class="task-title {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</p>
        @if ($task->description)
            <p class="mt-0.5 line-clamp-3 text-sm whitespace-pre-line text-muted [overflow-wrap:anywhere]">{{ $task->description }}</p>
        @endif
        @include('tasks._meta')
    </div>
    <div class="task-actions max-sm:flex-col">
        @include('tasks._row_actions')
    </div>
</li>
