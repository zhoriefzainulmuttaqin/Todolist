@can('update', $task)
    <a class="btn btn-quiet btn-icon" href="{{ route('tasks.edit', ['task' => $task, ...($displayQuery ?? [])]) }}" aria-label="Edit tugas {{ $task->title }}" title="Edit"><x-icon name="edit" /></a>
@endcan
@if ($onDashboard)
    @can('delete', $task)
        <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-ajax data-success="Tugas dihapus" data-confirm="Hapus tugas “{{ $task->title }}”?" data-confirm-label="Hapus">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-quiet btn-danger btn-icon" aria-label="Hapus tugas {{ $task->title }}" title="Hapus"><x-icon name="trash" /></button>
        </form>
    @endcan
@endif
