@php
    $columns = collect(\App\Models\Task::STATUS_LABELS)->filter(fn ($label, $status) => match ($filter) {
        'active' => $status !== 'done',
        'completed' => $status === 'done',
        default => true,
    });
    $byStatus = $tasks->getCollection()->groupBy('status');
@endphp

<section data-task-board aria-label="Board tugas" tabindex="0"
         class="relative grid auto-cols-[minmax(16rem,1fr)] grid-flow-col items-start gap-3 overflow-x-auto pb-3">
    @foreach ($columns as $status => $label)
        @php
            $items = $byStatus->get($status, collect());
            $lanes = $items->groupBy(fn ($task) => match ($agenda) {
                'today' => $task->due_date->toDateString() < $agendaDate ? 'overdue' : $agendaDate,
                'upcoming' => $task->due_date->toDateString(),
                default => '',
            });
        @endphp
        <section aria-label="{{ $label }}" class="min-w-0 rounded-xl bg-soft/70 p-2">
            <header class="flex items-center gap-2 px-2 pt-1 pb-3">
                <span aria-hidden="true" class="size-2 shrink-0 rounded-full {{ match ($status) { 'done' => 'bg-accent', 'waiting' => 'bg-danger', 'in_progress' => 'bg-ink', default => 'bg-line-strong' } }}"></span>
                <h2 class="text-sm font-semibold">{{ $label }}</h2>
                <span class="ml-auto text-xs font-medium text-muted tabular-nums" aria-label="{{ $boardCounts[$status] ?? 0 }} tugas">{{ $boardCounts[$status] ?? 0 }}</span>
            </header>
            @forelse ($lanes as $day => $lane)
                @if ($day !== '')
                    <h3 class="mb-1.5 px-2 text-xs font-semibold {{ $day === 'overdue' ? 'text-danger' : 'text-muted' }}">
                        @if ($day === 'overdue')
                            Terlambat
                        @elseif ($agenda === 'today')
                            Tenggat hari ini
                        @else
                            <a class="link" href="{{ route('tasks.index', ['view' => 'date', 'date' => $day, 'layout' => 'board'] + $filterQuery) }}">{{ $lane->first()->due_date->locale('id')->translatedFormat('j F Y') }}</a>
                        @endif
                    </h3>
                @endif
                <ul class="mb-2 grid gap-2 last:mb-0">
                    @foreach ($lane as $task)
                        <li class="panel min-w-0 p-1.5 shadow-xs">
                            <div class="flex items-start gap-1">
                                @include('tasks._check', ['onDashboard' => true])
                                <div class="min-w-0 flex-1 py-2 pr-1.5">
                                    <p class="task-title text-sm {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</p>
                                    @if ($task->description)<p class="mt-0.5 line-clamp-2 text-xs text-muted [overflow-wrap:anywhere]">{{ $task->description }}</p>@endif
                                    @include('tasks._meta', ['onDashboard' => true, 'inBoard' => true])
                                </div>
                            </div>
                            <div class="flex min-w-0 flex-wrap items-center justify-between gap-1 border-t border-line px-1.5 pt-1.5">
                                @can('updateStatus', $task)
                                    <form method="POST" action="{{ route('tasks.status', ['task' => $task, ...$displayQuery, ...$filterQuery, 'from' => 'tasks']) }}" data-ajax data-success="Status tugas diperbarui" class="flex min-w-0 flex-wrap items-center gap-1">
                                        @csrf @method('PATCH')
                                        <label class="sr-only" for="status-{{ $task->id }}">Status {{ $task->title }}</label>
                                        <select class="input !min-h-9 w-auto max-w-full !py-1 text-xs" id="status-{{ $task->id }}" name="status">
                                            @foreach (\App\Models\Task::STATUS_LABELS as $value => $statusLabel)
                                                <option value="{{ $value }}" @selected($task->status === $value)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm" aria-label="Pindahkan {{ $task->title }}" data-focus-key="move-task-{{ $task->id }}">Pindah</button>
                                    </form>
                                @endcan
                                <div class="task-actions ml-auto [&_.btn-icon]:size-9">
                                    @include('tasks._row_actions', ['onDashboard' => true])
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="rounded-lg border border-dashed border-line-strong px-2 py-6 text-center text-xs text-muted">{{ ($boardCounts[$status] ?? 0) > 0 ? 'Lihat halaman lain untuk tugas di kolom ini.' : 'Belum ada tugas' }}</p>
            @endforelse
        </section>
    @endforeach
</section>
