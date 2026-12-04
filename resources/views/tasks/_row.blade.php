<li class="task-row workspace-row">
    @include('tasks._check')

    <div class="task-row-body">
        <p class="task-title {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</p>
        @if ($task->description)
            <p class="mt-0.5 line-clamp-3 text-sm whitespace-pre-line text-muted [overflow-wrap:anywhere]">{{ $task->description }}</p>
        @endif
        @include('tasks._meta')
    </div>
    <div class="task-actions row-tools">
        @include('tasks._row_actions')
    </div>
</li>
