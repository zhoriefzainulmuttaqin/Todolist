<section class="panel task-calendar" aria-label="Kalender tugas">
    @php
        $firstWeek = $month->startOfWeek(\Carbon\CarbonImmutable::MONDAY);
        $lastWeek = $month->endOfMonth()->startOfWeek(\Carbon\CarbonImmutable::MONDAY);
    @endphp

    <header class="calendar-head">
        <h2 id="task-calendar-month" class="section-title">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
        <nav aria-label="Pindah bulan" class="calendar-month-nav">
            <a class="btn btn-quiet btn-icon" data-nav data-focus-key="month-prev" aria-label="Bulan sebelumnya" title="Bulan sebelumnya"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $month->subMonth()->format('Y-m')]) + $filterQuery) }}"><x-icon name="chevron-left" /></a>
            <a class="btn" data-nav data-focus-key="month-current"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $today->format('Y-m')]) + $filterQuery) }}">Bulan ini</a>
            <a class="btn btn-quiet btn-icon" data-nav data-focus-key="month-next" aria-label="Bulan berikutnya" title="Bulan berikutnya"
               href="{{ route('tasks.index', array_replace($displayQuery, ['month' => $month->addMonth()->format('Y-m')]) + $filterQuery) }}"><x-icon name="chevron-right" /></a>
        </nav>
    </header>

    <table class="calendar-grid" aria-labelledby="task-calendar-month">
        <thead>
            <tr>
                @foreach (['Senin' => 'Sen', 'Selasa' => 'Sel', 'Rabu' => 'Rab', 'Kamis' => 'Kam', 'Jumat' => 'Jum', 'Sabtu' => 'Sab', 'Minggu' => 'Min'] as $day => $short)
                    <th scope="col" abbr="{{ $day }}">{{ $short }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @for ($week = $firstWeek; $week->lte($lastWeek); $week = $week->addWeek())
                <tr>
                    @for ($offset = 0; $offset < 7; $offset++)
                        @php
                            $date = $week->addDays($offset);
                            $dateValue = $date->toDateString();
                            $inMonth = $date->isSameMonth($month);
                            $isToday = $date->isSameDay($today);
                            $dayTasks = $inMonth ? $groups->get($dateValue, collect()) : collect();
                            $dayUrl = route('tasks.index', ['view' => 'date', 'date' => $dateValue] + $filterQuery);
                        @endphp
                        <td class="calendar-day" @if (! $inMonth) data-outside-month @endif @if ($isToday && $inMonth) data-today @endif>
                            @if ($inMonth)
                                <a class="calendar-date" href="{{ $dayUrl }}"
                                   aria-label="{{ $date->locale('id')->translatedFormat('l, j F Y') }}, {{ $dayTasks->count() }} tugas"
                                   @if ($isToday) aria-current="date" @endif>
                                    <time class="calendar-date-number" datetime="{{ $dateValue }}">{{ $date->day }}</time>
                                    @if ($dayTasks->isNotEmpty())
                                        <span class="calendar-task-count" aria-hidden="true">{{ $dayTasks->count() }}</span>
                                    @endif
                                </a>
                                @if ($dayTasks->isNotEmpty())
                                    <ul class="calendar-events">
                                        @foreach ($dayTasks->take(3) as $task)
                                            @php
                                                $eventState = match (true) {
                                                    $task->is_completed => 'done',
                                                    $date->lt($today) => 'late',
                                                    $task->status === \App\Models\Task::STATUS_WAITING => 'waiting',
                                                    default => 'planned',
                                                };
                                            @endphp
                                            <li class="calendar-event-row">
                                                @can('update', $task)
                                                    <a class="calendar-event" data-state="{{ $eventState }}" title="{{ $task->title }}"
                                                       href="{{ route('tasks.edit', ['task' => $task, ...$displayQuery, ...$filterQuery, 'from' => 'tasks']) }}">{{ $task->title }}</a>
                                                @else
                                                    <span class="calendar-event" data-state="{{ $eventState }}" title="{{ $task->title }}">{{ $task->title }}</span>
                                                @endcan
                                                @include('tasks._focus', ['focusContext' => 'calendar'])
                                            </li>
                                        @endforeach
                                        @if ($dayTasks->count() > 3)
                                            <li><a class="calendar-more link" href="{{ $dayUrl }}">+{{ $dayTasks->count() - 3 }} lainnya</a></li>
                                        @endif
                                    </ul>
                                @endif
                            @else
                                <span class="calendar-date-number" aria-hidden="true">{{ $date->day }}</span>
                            @endif
                        </td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>

    @if ($tasks->isEmpty() || $unscheduledCount > 0)
        <footer class="calendar-footer">
            @if ($tasks->isEmpty())
                <p class="text-muted">{{ $search === '' ? 'Tidak ada tugas bertanggal di bulan ini.' : 'Tidak ada hasil untuk pencarian ini.' }}</p>
            @endif
            @if ($unscheduledCount > 0)
                <a class="link" href="{{ route('tasks.index', ['view' => 'inbox'] + $filterQuery) }}">{{ $unscheduledCount }} tugas tanpa tenggat</a>
            @endif
        </footer>
    @endif
</section>
