@php($isFocused = in_array($task->id, $focusedTaskIds, true))
<form method="POST" action="{{ route('tasks.focus', $task) }}" data-ajax data-success="{{ $isFocused ? 'Tugas dikeluarkan dari fokus hari ini' : 'Tugas ditambahkan ke fokus hari ini' }}">
    @csrf @method('PATCH')
    <input type="hidden" name="focused" value="{{ $isFocused ? 0 : 1 }}">
    <button type="submit" class="btn btn-quiet btn-icon focus-toggle" aria-pressed="{{ $isFocused ? 'true' : 'false' }}"
            aria-label="Fokus hari ini untuk {{ $task->title }}" data-focus-key="{{ $focusContext === 'today' ? 'focus-heading' : 'focus-'.$focusContext.'-'.$task->id }}"
            title="{{ $isFocused ? 'Keluarkan dari fokus hari ini' : 'Tambahkan ke fokus hari ini' }}"><x-icon name="sun" /></button>
</form>
