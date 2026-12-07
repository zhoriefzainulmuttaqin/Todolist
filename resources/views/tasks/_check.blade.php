@can('updateStatus', $task)
    <form method="POST" action="{{ route('tasks.toggle', $task) }}" @if ($onDashboard) data-ajax @endif @unless ($task->is_completed) data-completing @endunless>
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="{{ $task->is_completed ? 'todo' : 'done' }}">
        <button type="submit" class="task-check" data-focus-key="{{ $checkFocusKey ?? 'task-'.$task->id }}" data-priority="{{ $task->priority }}"
                aria-label="Status selesai untuk {{ $task->title }}" aria-pressed="{{ $task->is_completed ? 'true' : 'false' }}"
                title="{{ $task->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}">
            <span><x-icon name="check" /></span>
        </button>
    </form>
@else
    <span class="task-check" data-completed="{{ $task->is_completed ? 'true' : 'false' }}" data-priority="{{ $task->priority }}" role="img" aria-label="{{ \App\Models\Task::STATUS_LABELS[$task->status] ?? 'Aktif' }}">
        <span><x-icon name="check" /></span>
    </span>
@endcan
