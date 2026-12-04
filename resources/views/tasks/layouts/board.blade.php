@php
    $sections = match ($agenda) {
        'today' => collect($filter === 'completed' ? [$agendaDate] : ['overdue', $agendaDate])
            ->mapWithKeys(fn ($day) => [$day => $groups->get($day, collect())]),
        'upcoming' => $groups,
        default => collect(match ($filter) {
            'active' => ['active'],
            'completed' => ['completed'],
            default => ['active', 'completed'],
        })->mapWithKeys(fn ($status) => [$status => $tasks->getCollection()->where('is_completed', $status === 'completed')]),
    };
@endphp

<section aria-label="Board tugas" tabindex="0"
         class="relative grid auto-cols-[minmax(17rem,1fr)] grid-flow-col items-start gap-3 overflow-x-auto pb-3">
    @foreach ($sections as $key => $items)
        <section class="rounded-xl bg-soft/70 p-2">
            <header class="flex items-center gap-2 px-2 pt-1 pb-3">
                <span aria-hidden="true" class="size-2 rounded-full {{ match ($key) { 'overdue' => 'bg-danger', 'completed' => 'bg-accent', default => 'bg-line-strong' } }}"></span>
                <h2 class="text-sm font-semibold">
                    @switch($key)
                        @case('overdue') Terlambat @break
                        @case('active') Aktif @break
                        @case('completed') Selesai @break
                        @default
                            @if ($agenda === 'today')
                                Tenggat hari ini
                            @else
                                <a class="link" href="{{ route('tasks.index', ['view' => 'date', 'date' => $key, 'layout' => 'board'] + $filterQuery) }}">{{ $items->first()->due_date->locale('id')->translatedFormat('j F Y') }}</a>
                            @endif
                    @endswitch
                </h2>
                <span class="ml-auto text-xs font-medium text-muted tabular-nums">{{ $items->count() }}</span>
            </header>
            <ul class="grid gap-2">
                @forelse ($items as $task)
                    <li class="panel p-1.5 shadow-xs">
                        <div class="flex items-start gap-1">
                            @include('tasks._check', ['onDashboard' => true])
                            <div class="min-w-0 flex-1 py-2 pr-1.5">
                                <p class="task-title text-sm {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</p>
                                @if ($task->description)<p class="mt-0.5 line-clamp-2 text-xs text-muted [overflow-wrap:anywhere]">{{ $task->description }}</p>@endif
                                @include('tasks._meta', ['onDashboard' => true])
                            </div>
                        </div>
                        <div class="task-actions -mt-2 justify-end [&_.btn-icon]:size-9">
                            @include('tasks._row_actions', ['onDashboard' => true])
                        </div>
                    </li>
                @empty
                    <li class="rounded-lg border border-dashed border-line-strong px-2 py-6 text-center text-xs text-muted">Belum ada tugas</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</section>
