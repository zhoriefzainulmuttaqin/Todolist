<div class="today-agenda" data-task-agenda>
    <section class="panel agenda-panel" aria-labelledby="today-focus">
        <header class="agenda-heading">
            <x-icon name="sun" /><h2 id="today-focus" class="section-title" tabindex="-1" data-focus-key="focus-heading">Fokus hari ini</h2>
            <span class="agenda-count" aria-label="{{ count($focusedTaskIds) }} dari 3 tugas">{{ count($focusedTaskIds) }}/3</span>
        </header>
        @if ($focusTasks->isNotEmpty())
            <ul class="agenda-items">
                @foreach ($focusTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'focus-task-'.$task->id])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            <span class="task-status" data-status="{{ $task->status }}">{{ \App\Models\Task::STATUS_LABELS[$task->status] }}</span>
                        </div>
                        @include('tasks._focus', ['focusContext' => 'today'])
                    </li>
                @endforeach
            </ul>
        @endif
        @if (count($focusedTaskIds) > $focusTasks->count())
            <a class="link agenda-more" href="{{ route('tasks.index', ['view' => 'today']) }}#today-focus">{{ count($focusedTaskIds) - $focusTasks->count() }} fokus di luar filter ini</a>
        @endif
        @if (count($focusedTaskIds) < 3)
            @include('tasks._focus_picker')
        @endif
    </section>
    @if ($overdueCount > 0)
        <details class="panel agenda-panel agenda-overdue group/agenda" data-agenda-disclosure="overdue">
            @php($oldestDueDate = $overdueTasks->first()?->due_date)
            @include('tasks._agenda_summary', [
                'headingId' => 'today-overdue', 'focusKey' => 'overdue-heading', 'icon' => 'alert',
                'label' => 'Terlambat', 'count' => $overdueCount,
                'hint' => $oldestDueDate ? 'Terlama '.(int) $today->setDateFrom($oldestDueDate)->diffInDays($today).' hari' : null,
            ])
            <ul class="agenda-items">
                @foreach ($overdueTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'overdue-heading'])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            @include('tasks._due_action')
                        </div>
                        @include('tasks._focus', ['focusContext' => 'overdue'])
                    </li>
                @endforeach
            </ul>
            @if ($overdueCount > $overdueTasks->count())
                <a class="link agenda-more" href="{{ route('tasks.index', ['view' => 'today', 'filter' => 'active'] + array_diff_key($filterQuery, ['q' => true])) }}#task-list-heading">Lihat daftar tenggat <x-icon name="chevron-right" /></a>
            @endif
        </details>
    @endif
    @if ($followUpTasks->isNotEmpty())
        <details class="panel agenda-panel group/agenda" data-agenda-disclosure="follow-up">
            @include('tasks._agenda_summary', [
                'headingId' => 'today-follow-up', 'focusKey' => 'follow-up-heading', 'icon' => 'upcoming',
                'label' => 'Tindak lanjut', 'count' => $followUpTasks->count(),
            ])
            <ul class="agenda-items">
                @foreach ($followUpTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'follow-up-heading'])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            <p class="agenda-detail"><time datetime="{{ $task->follow_up_date->toDateString() }}">{{ $task->follow_up_date->locale('id')->translatedFormat('j M Y') }}</time>@if (($name = $task->picName()) !== null) · PIC {{ $name }}@endif</p>
                            @if ($task->follow_up_note !== null)<p class="agenda-note">{{ $task->follow_up_note }}</p>@endif
                        </div>
                        @include('tasks._focus', ['focusContext' => 'follow-up'])
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
    @if ($decisionTasks->isNotEmpty())
        <details class="panel agenda-panel group/agenda" data-agenda-disclosure="decisions">
            @include('tasks._agenda_summary', [
                'headingId' => 'today-decisions', 'focusKey' => 'decision-heading', 'icon' => 'flag',
                'label' => 'Perlu keputusan', 'count' => $decisionTasks->count(),
            ])
            <ul class="agenda-items">
                @foreach ($decisionTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'decision-heading'])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            @php($name = $task->picName())
                            @if ($task->due_date || $name !== null)
                                <p class="agenda-detail">
                                    @if ($task->due_date)Tenggat <time datetime="{{ $task->due_date->toDateString() }}">{{ $task->due_date->locale('id')->translatedFormat('j M Y') }}</time>@endif
                                    @if ($task->due_date && $name !== null) · @endif
                                    @if ($name !== null)PIC {{ $name }}@endif
                                </p>
                            @endif
                        </div>
                        @include('tasks._focus', ['focusContext' => 'decision'])
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
    @if (! $overdueCount && $followUpTasks->isEmpty() && $decisionTasks->isEmpty())
        <p class="agenda-empty flex items-center gap-2 self-center"><x-icon name="check" />Tidak ada yang perlu ditindaklanjuti hari ini.</p>
    @endif
</div>
