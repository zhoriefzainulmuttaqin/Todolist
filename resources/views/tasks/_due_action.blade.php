@php
    $dueDate = $task->due_date;
    $absoluteDate = $dueDate->locale('id')->translatedFormat('j M Y');
    $daysUntilDue = (int) $today->diffInDays($today->setDateFrom($dueDate));
    $overdue = ! $task->is_completed && $daysUntilDue < 0;
    $dueLabel = match (true) {
        $overdue => 'Terlambat '.abs($daysUntilDue).' hari',
        $daysUntilDue === 0 => 'Hari ini',
        $daysUntilDue === 1 => 'Besok',
        default => $absoluteDate,
    };
@endphp
<span @class(['meta', 'badge badge-danger' => $overdue])>
    <x-icon :name="$overdue ? 'alert' : 'calendar'" />
    <time datetime="{{ $dueDate->toDateString() }}" title="{{ $absoluteDate }}">{{ $dueLabel }}</time>
</span>
@if ($overdue && ($allowReschedule ?? true))
    @can('update', $task)
        <details class="min-w-0 max-w-full text-xs">
            <summary class="link w-fit cursor-pointer py-1">Jadwalkan ulang</summary>
            <form method="POST" action="{{ route('tasks.reschedule', $task) }}" data-ajax data-success="Tenggat diperbarui" class="flex flex-wrap items-end gap-2 py-2">
                @csrf @method('PATCH')
                <label class="field min-w-0">
                    Tenggat baru
                    <input type="date" name="due_date" value="{{ $today->toDateString() }}" min="{{ $today->toDateString() }}" required class="input max-w-full">
                </label>
                <button class="btn btn-sm" type="submit" data-focus-key="{{ $agenda === 'today' ? 'focus-heading' : 'filter-'.$filter }}">Simpan</button>
            </form>
        </details>
    @endcan
@endif
