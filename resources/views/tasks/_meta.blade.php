@php
    $overdue = $task->due_date && ! $task->is_completed && $task->due_date->toDateString() < now('Asia/Jakarta')->toDateString();
@endphp
<div class="task-meta">
    <span class="meta"><x-icon name="{{ match ($task->work_type) { 'monitor' => 'eye', 'decision' => 'flag', default => 'list-checks' } }}" />{{ \App\Models\Task::WORK_TYPE_LABELS[$task->work_type] }}</span>
    @if (($name = $task->picName()) !== null)<span class="meta"><x-icon name="user" />PIC {{ $name }}</span>@endif
    @if (! ($inBoard ?? false) && in_array($task->status, ['in_progress', 'waiting'], true))
        <span class="task-status" data-status="{{ $task->status }}">{{ \App\Models\Task::STATUS_LABELS[$task->status] }}</span>
    @endif
    @if ($task->due_date)
        <span class="meta {{ $overdue ? 'badge badge-danger' : '' }}"><x-icon name="calendar" />Tenggat <time datetime="{{ $task->due_date->toDateString() }}">{{ $task->due_date->locale('id')->translatedFormat('d M Y') }}</time>{{ $overdue ? ' · lewat' : '' }}</span>
    @endif
    @if ($task->follow_up_date)
        <span class="meta"><x-icon name="upcoming" />Tindak lanjut <time datetime="{{ $task->follow_up_date->toDateString() }}">{{ $task->follow_up_date->locale('id')->translatedFormat('d M Y') }}</time></span>
    @endif
    @if ($task->priority === 'high')
        <span class="badge badge-warn"><x-icon name="flag" class="size-3" />Prioritas tinggi</span>
    @elseif ($task->priority === 'low')
        <span class="meta"><x-icon name="flag" />Prioritas rendah</span>
    @endif
    @if ($onDashboard)
        @if ($task->category)<span class="meta"><x-icon name="tag" />{{ $task->category }}</span>@endif
        @if ($task->source === 'ai')<span class="badge"><x-icon name="sparkles" class="size-3" />AI</span>@endif
        @if ($task->directive_id && $task->user_id === auth()->id())
            <a class="meta link" href="{{ route('directives.show', $task->directive_id) }}"><x-icon name="file" />Lihat arahan</a>
        @endif
        @if (($project ?? null) === null && $task->project)
            <a class="meta link" href="{{ route('tasks.index', ['project' => $task->project_id]) }}"><x-icon name="folder" />{{ $task->project->name }}</a>
        @endif
    @endif
</div>
