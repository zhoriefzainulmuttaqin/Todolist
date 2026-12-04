@can('update', $task)
    <form method="POST" action="{{ route('tasks.toggle', $task) }}" @if ($onDashboard) data-ajax @endif>
        @csrf @method('PATCH')
        <button type="submit" class="task-check" data-focus-key="task-{{ $task->id }}" data-priority="{{ $task->priority }}"
                aria-label="Status selesai untuk {{ $task->title }}" aria-pressed="{{ $task->is_completed ? 'true' : 'false' }}"
                title="{{ $task->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}">
            <span><x-icon name="check" /></span>
        </button>
    </form>
@else
    <span class="task-check" data-completed="{{ $task->is_completed ? 'true' : 'false' }}" data-priority="{{ $task->priority }}" role="img" aria-label="{{ $task->is_completed ? 'Selesai' : 'Aktif' }}">
        <span><x-icon name="check" /></span>
    </span>
@endcan
