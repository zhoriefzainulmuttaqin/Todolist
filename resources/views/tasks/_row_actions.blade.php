@php($rowQuery = $onDashboard ? ($displayQuery ?? []) + ($filterQuery ?? []) + ['from' => 'tasks'] : [])
@if ($onDashboard)
    @include('tasks._focus', ['focusContext' => 'list'])
@endif
@unless ($compact ?? false)
    @can('update', $task)
        <a class="btn btn-quiet btn-icon" href="{{ route('tasks.edit', ['task' => $task, ...$rowQuery]) }}" aria-label="Edit tugas {{ $task->title }}" title="Edit"><x-icon name="edit" /></a>
    @endcan
    @can('view', $task)
        <a class="btn btn-quiet btn-icon" href="{{ route('tasks.history', ['task' => $task, ...$rowQuery]) }}" aria-label="Riwayat {{ $task->title }}" title="Riwayat"><x-icon name="list-checks" /></a>
    @endcan
@endunless
@can('delete', $task)
    <form method="POST" action="{{ route('tasks.destroy', $task) }}" @if ($onDashboard) data-ajax data-success="Tugas diarsipkan" @endif data-confirm="Arsipkan tugas “{{ $task->title }}”? Tugas dapat dipulihkan dari Arsip." data-confirm-label="Arsipkan">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-quiet btn-icon" aria-label="Arsipkan {{ $task->title }}" title="Arsipkan"><x-icon name="inbox" /></button>
    </form>
@endcan
