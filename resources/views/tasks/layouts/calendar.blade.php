<section class="panel task-calendar" aria-label="Kalender tugas">
    <header class="calendar-head">
        <h2 class="section-title">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
        <nav aria-label="Pindah bulan" class="flex items-center gap-1">
            <a class="btn btn-quiet btn-icon" data-nav data-focus-key="month-prev" aria-label="Bulan sebelumnya" title="Bulan sebelumnya"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $month->subMonth()->format('Y-m')]) + $filterQuery) }}"><x-icon name="chevron-left" /></a>
            <a class="btn btn-sm" data-nav data-focus-key="month-current"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $today->format('Y-m')]) + $filterQuery) }}">Bulan ini</a>
            <a class="btn btn-quiet btn-icon" data-nav data-focus-key="month-next" aria-label="Bulan berikutnya" title="Bulan berikutnya"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $month->addMonth()->format('Y-m')]) + $filterQuery) }}"><x-icon name="chevron-right" /></a>
        </nav>
    </header>

    <div class="calendar-weekdays grid grid-cols-7 border-b border-line text-center text-[0.7rem] font-semibold text-muted sm:text-left sm:text-xs">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
            <div class="px-1 py-2 sm:px-3">{{ $weekday }}</div>
        @endforeach
    </div>
    <ol class="-mb-px grid grid-cols-7">
        @for ($offset = 1; $offset < $month->dayOfWeekIso; $offset++)
            <li class="calendar-day bg-soft/50" aria-hidden="true"></li>
        @endfor
        @for ($dayNumber = 1; $dayNumber <= $month->daysInMonth; $dayNumber++)
            @php
                $date = $month->day($dayNumber);
                $dayTasks = $groups->get($date->toDateString(), collect());
                $dayUrl = route('tasks.index', ['view' => 'date', 'date' => $date->toDateString()] + $filterQuery);
            @endphp
            <li @class(['calendar-day', 'calendar-today' => $date->isSameDay($today)])>
                <a class="calendar-date" href="{{ $dayUrl }}"
                   aria-label="{{ $date->locale('id')->translatedFormat('l, j F Y') }}, {{ $dayTasks->count() }} tugas"
                   @if($date->isSameDay($today)) aria-current="date" @endif>{{ $dayNumber }}</a>
                @if ($dayTasks->isNotEmpty())
                    <p class="mt-0.5 flex justify-center sm:hidden" aria-hidden="true"><span class="calendar-task-count">{{ $dayTasks->count() }}</span></p>
                    <ul class="mt-1 hidden gap-1 sm:grid">
                        @foreach ($dayTasks->take(3) as $task)
                            <li class="calendar-event-row">
                                @can('update', $task)
                                    <a class="calendar-event {{ $task->is_completed ? 'calendar-event-done' : '' }}" title="{{ $task->title }}" href="{{ route('tasks.edit', ['task' => $task, ...$displayQuery, ...$filterQuery, 'from' => 'tasks']) }}">{{ $task->title }}</a>
                                @else
                                    <span class="calendar-event {{ $task->is_completed ? 'calendar-event-done' : '' }}" title="{{ $task->title }}">{{ $task->title }}</span>
                                @endcan
                                @include('tasks._focus', ['focusContext' => 'calendar'])
                            </li>
                        @endforeach
                        @if ($dayTasks->count() > 3)
                            <li><a class="link block px-1.5 text-xs" href="{{ $dayUrl }}">+{{ $dayTasks->count() - 3 }} lainnya</a></li>
                        @endif
                    </ul>
                @endif
            </li>
        @endfor
    </ol>

    @if ($tasks->isEmpty() || $unscheduledCount > 0)
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 py-3 text-sm">
            @if ($tasks->isEmpty())
                <p class="text-muted">{{ $search === '' ? 'Tidak ada tugas bertanggal di bulan ini.' : 'Tidak ada hasil untuk pencarian ini.' }}</p>
            @endif
            @if ($unscheduledCount > 0)
                <a class="link" href="{{ route('tasks.index', ['view' => 'inbox'] + $filterQuery) }}">{{ $unscheduledCount }} tugas tanpa tenggat</a>
            @endif
        </div>
    @endif
</section>
